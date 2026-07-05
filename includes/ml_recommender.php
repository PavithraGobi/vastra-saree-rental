<?php
/**
 * includes/ml_recommender.php
 * ============================================================================
 * NEW FILE — additive ML integration layer.
 *
 * Calls the VASTRA-Vision FastAPI service for ranked + explained saree
 * recommendations. On any failure (timeout, non-200, malformed JSON), falls
 * back to the EXACT existing rule-based query that product.php already used
 * for "You May Also Like" (same occasion, exclude current saree, newest
 * first) — so a Python outage never breaks the customer-facing site.
 *
 * Every call, whether served by ML or fallback, is logged to
 * ml_recommendation_log so admin/ml-insights.php can report serve rate,
 * latency, and conversion. Logging failures are caught and ignored — a
 * broken log INSERT must never break the page that's rendering recommendations
 * for a real visitor.
 *
 * Usage (see product.php integration point):
 *   require_once 'includes/ml_recommender.php';
 *   $result = getMLRecommendations(['occasion' => $saree['occasion']], $id, 4);
 *   $relatedIds   = array_column($result['items'], 'saree_id');
 *   $reasonsById  = array_column($result['items'], 'reasons', 'saree_id');
 * ============================================================================
 */

if (!defined('ML_SERVICE_URL')) {
    define('ML_SERVICE_URL', getenv('ML_SERVICE_URL') ?: 'http://127.0.0.1:8001');
}
if (!defined('ML_TIMEOUT_MS')) {
    define('ML_TIMEOUT_MS', 800); // hard cap — fallback triggers past this, no exceptions
}

if (!function_exists('getMLRecommendations')) {
    /**
     * @param array $context  ['occasion' => string|null, 'budget_max' => float|null]
     * @param int|null $excludeId  current saree id to exclude (product.php "related" use case)
     * @param int $topN
     * @return array{
     *   items: array<int, array{saree_id:int, score:?float, confidence:string, reasons:string[]}>,
     *   served_by: 'ml'|'fallback'
     * }
     */
    function getMLRecommendations(array $context, ?int $excludeId = null, int $topN = 4): array {
        $servedBy  = 'ml';
        $latencyMs = null;
        $items     = [];

        $payload = json_encode([
            'context_occasion'  => $context['occasion']    ?? null,
            'exclude_saree_id'  => $excludeId,
            'budget_max'        => $context['budget_max']  ?? null,
            'top_n'             => $topN,
        ]);

        $ch = curl_init(rtrim(ML_SERVICE_URL, '/') . '/recommend');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT_MS     => ML_TIMEOUT_MS,
            CURLOPT_CONNECTTIMEOUT_MS => ML_TIMEOUT_MS,
            CURLOPT_RETURNTRANSFER => true,
        ]);

        $start    = microtime(true);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_errno($ch);
        $latencyMs = (int) round((microtime(true) - $start) * 1000);
        curl_close($ch);

        $decoded = ($response !== false) ? json_decode($response, true) : null;

        if ($curlErr !== 0 || $httpCode !== 200 || !is_array($decoded) || !isset($decoded['results'])) {
            // Covers: timeout, connection refused (service down), non-200,
            // malformed/empty body. Any of these → fallback, never an error
            // shown to the visitor.
            $servedBy = 'fallback';
            $items    = getFallbackRelated($context, $excludeId, $topN);
        } else {
            $items = array_map(static function (array $r): array {
                return [
                    'saree_id'   => (int) $r['saree_id'],
                    'score'      => isset($r['score']) ? (float) $r['score'] : null,
                    'confidence' => $r['confidence'] ?? 'bootstrapped',
                    'reasons'    => $r['reasons']     ?? [],
                ];
            }, $decoded['results']);

            // The model legitimately found nothing in-catalog for this
            // context (e.g. occasion with zero matching available sarees) —
            // honest empty result, not an error, but still worth falling
            // back to the rule-based query so the page isn't left blank.
            if (empty($items)) {
                $servedBy = 'fallback';
                $items    = getFallbackRelated($context, $excludeId, $topN);
            }
        }

        logMLRecommendation($items, $context, $servedBy, $latencyMs);

        return ['items' => $items, 'served_by' => $servedBy];
    }
}

if (!function_exists('getFallbackRelated')) {
    /**
     * The exact rule-based query product.php used before the ML layer
     * existed (same occasion, exclude current saree, available only,
     * newest first). Kept identical on purpose — this is the proven
     * baseline being augmented, not replaced.
     */
    function getFallbackRelated(array $context, ?int $excludeId, int $topN): array {
        global $pdo;

        $occasion = $context['occasion'] ?? null;
        if ($occasion === null) {
            // No occasion to match on at all — return newest available,
            // same spirit as the original query's intent.
            $stmt = $pdo->prepare("
                SELECT id FROM sarees
                WHERE available = 1 AND id != ?
                ORDER BY id DESC LIMIT ?
            ");
            $stmt->execute([$excludeId ?? 0, $topN]);
        } else {
            $stmt = $pdo->prepare("
                SELECT id FROM sarees
                WHERE available = 1 AND occasion = ? AND id != ?
                ORDER BY id DESC LIMIT ?
            ");
            $stmt->execute([$occasion, $excludeId ?? 0, $topN]);
        }

        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN);

        return array_map(static function ($sareeId) use ($occasion): array {
            return [
                'saree_id'   => (int) $sareeId,
                'score'      => null,
                'confidence' => 'bootstrapped',
                'reasons'    => $occasion ? ["Same occasion match: {$occasion}"] : ['Recently added'],
            ];
        }, $rows);
    }
}

if (!function_exists('logMLRecommendation')) {
    function logMLRecommendation(array $items, array $context, string $servedBy, ?int $latencyMs): void {
        global $pdo;

        if (empty($items)) {
            return; // nothing to log
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO ml_recommendation_log
                    (context_type, context_occasion, user_id, saree_id, rank_position,
                     score, confidence, served_by, latency_ms, model_version)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $contextType = $context['context_type'] ?? 'product_page';
            $userId      = $_SESSION['user_id'] ?? null;

            foreach ($items as $i => $item) {
                $stmt->execute([
                    $contextType,
                    $context['occasion'] ?? null,
                    $userId,
                    $item['saree_id'],
                    $i + 1,
                    $item['score'],
                    $item['confidence'],
                    $servedBy,
                    $latencyMs,
                    $item['model_version'] ?? null,
                ]);
            }
        } catch (PDOException $e) {
            // Logging must never break the page a real visitor is looking
            // at. Same defensive pattern as the existing reviews-fetch
            // try/catch in product.php.
            error_log('ml_recommendation_log insert failed: ' . $e->getMessage());
        }
    }
}
