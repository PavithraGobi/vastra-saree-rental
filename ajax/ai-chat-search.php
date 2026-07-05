<?php
/**
 * ajax/ai-chat-search.php
 * ============================================================================
 * Backs the floating "saree search assistant" chat widget.
 *
 * Tries the real semantic search engine first (ml_service/model/semantic_search.py
 * — the sentence-transformer embeddings built and evaluated as part of the
 * VASTRA-Vision ML layer). If that service is unreachable or returns no
 * results, falls back to the original rule-based aiParseSearchQuery() parser
 * — same fallback philosophy already used by includes/ml_recommender.php for
 * the product recommender, so the chat widget never breaks even if Python/
 * uvicorn isn't running.
 *
 * Response shape is unchanged from the original rule-based-only version, so
 * js/ai-chat-widget.js needs zero changes.
 * ============================================================================
 */

require_once '../config/db.php';
require_once '../config/app.php';
require_once '../includes/csrf.php';
require_once '../includes/ai_helper.php';

header('Content-Type: application/json');

csrfVerifyAjax();

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$message = trim((string) ($data['message'] ?? ''));

if ($message === '') {
    echo json_encode(['success' => false, 'message' => 'Please type what you\'re looking for.']);
    exit;
}

if (mb_strlen($message) > 300) {
    $message = mb_substr($message, 0, 300);
}

// ── Attempt 1: real semantic search (ml_service) ──────────────────────────
// Short timeout — this is a chat widget, not a batch job. If the ML service
// is slow or down, fail fast and fall back rather than hang the UI.
define('ML_SERVICE_URL', getenv('ML_SERVICE_URL') ?: 'http://localhost:8000');

$semanticIds = [];
$usedSemantic = false;

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => ML_SERVICE_URL . '/semantic-search?q=' . urlencode($message) . '&top_n=6',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 1,
    CURLOPT_TIMEOUT => 3,
]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($response !== false && $httpCode === 200) {
    $json = json_decode($response, true);
    if (is_array($json) && !empty($json['results']) && ($json['served_by'] ?? '') === 'semantic') {
        $semanticIds = array_map(static fn($r) => (int) $r['saree_id'], $json['results']);
        $usedSemantic = true;
    }
}

$parsed = aiParseSearchQuery($message); // still computed — used for the "understood" reply text either way

if ($usedSemantic && !empty($semanticIds)) {
    // ── Fetch full saree rows for the semantic results, preserving rank order ──
    $placeholders = implode(',', array_fill(0, count($semanticIds), '?'));
    $stmt = $pdo->prepare("
        SELECT id, name, occasion, fabric, color, price_per_day, deposit_amount, image, badge
        FROM sarees
        WHERE id IN ($placeholders) AND available = 1
    ");
    $stmt->execute($semanticIds);
    $rows = $stmt->fetchAll();

    // Re-order to match semantic ranking (SQL IN() does not preserve order)
    $rowsById = [];
    foreach ($rows as $row) {
        $rowsById[(int) $row['id']] = $row;
    }
    $results = array_values(array_filter(array_map(
        static fn($id) => $rowsById[$id] ?? null,
        $semanticIds
    )));
} else {
    // ── Fallback: original rule-based structured search ──────────────────
    $where  = ['available = 1'];
    $params = [];

    if ($parsed['occasion'])  { $where[] = 'occasion = ?';        $params[] = $parsed['occasion']; }
    if ($parsed['fabric'])    { $where[] = 'fabric = ?';          $params[] = $parsed['fabric']; }
    if ($parsed['color'])     { $where[] = 'color = ?';           $params[] = $parsed['color']; }
    if ($parsed['max_price'] !== null) { $where[] = 'price_per_day <= ?'; $params[] = $parsed['max_price']; }

    if (!$parsed['occasion'] && !$parsed['fabric'] && !$parsed['color'] && $parsed['max_price'] === null) {
        $kw = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $parsed['keywords']);
        $where[]  = '(name LIKE ? OR occasion LIKE ? OR fabric LIKE ? OR color LIKE ?)';
        $params[] = "%$kw%"; $params[] = "%$kw%"; $params[] = "%$kw%"; $params[] = "%$kw%";
    }

    $sql = "SELECT id, name, occasion, fabric, color, price_per_day, deposit_amount, image, badge
            FROM sarees WHERE " . implode(' AND ', $where) . "
            ORDER BY created_at DESC LIMIT 6";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $results = $stmt->fetchAll();
}

$products = array_map(static function (array $row): array {
    return [
        'id'       => (int) $row['id'],
        'name'     => $row['name'],
        'occasion' => $row['occasion'],
        'fabric'   => $row['fabric'],
        'color'    => $row['color'],
        'price'    => (float) $row['price_per_day'],
        'deposit'  => (float) $row['deposit_amount'],
        'image'    => $row['image'],
        'badge'    => $row['badge'],
        'url'      => url('product.php?id=' . (int) $row['id']),
    ];
}, $results);

$understoodBits = [];
if ($parsed['color'])    $understoodBits[] = mb_strtolower($parsed['color']);
if ($parsed['fabric'])   $understoodBits[] = mb_strtolower($parsed['fabric']);
if ($parsed['occasion']) $understoodBits[] = 'for ' . mb_strtolower($parsed['occasion']);
if ($parsed['max_price'] !== null) $understoodBits[] = 'under ₹' . number_format($parsed['max_price']);

if (empty($products)) {
    $reply = $understoodBits
        ? 'I looked for ' . implode(' ', $understoodBits) . ' sarees but couldn\'t find a match. Try browsing all sarees instead?'
        : 'I couldn\'t quite match that to our catalog. Try mentioning a color, fabric, occasion, or budget.';
} else {
    $reply = $understoodBits
        ? 'Here are some ' . implode(' ', $understoodBits) . ' sarees I found:'
        : 'Here\'s what I found for "' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '":';
}

echo json_encode([
    'success'      => true,
    'reply'        => $reply,
    'products'     => $products,
    'powered_by'   => $usedSemantic ? 'semantic_ml' : 'keyword_fallback', // for your own debugging/demo, not shown in UI
]);