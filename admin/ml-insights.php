<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();
$admin_active = 'ml_insights';

// ── Serve rate: ML vs fallback, last 30 days ───────────────────────────
$servedByStats = $pdo->query("
    SELECT served_by, COUNT(*) as cnt
    FROM ml_recommendation_log
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY served_by
")->fetchAll(PDO::FETCH_KEY_PAIR);
$mlServedCount       = (int)($servedByStats['ml'] ?? 0);
$fallbackServedCount = (int)($servedByStats['fallback'] ?? 0);
$totalServed         = $mlServedCount + $fallbackServedCount;
$mlServeRatePct      = $totalServed > 0 ? round(($mlServedCount / $totalServed) * 100, 1) : 0;

// ── Average latency for ML-served recommendations ──────────────────────
$avgLatencyMs = $pdo->query("
    SELECT AVG(latency_ms) FROM ml_recommendation_log
    WHERE served_by = 'ml' AND latency_ms IS NOT NULL
")->fetchColumn();
$avgLatencyMs = $avgLatencyMs !== null ? round((float)$avgLatencyMs) : null;

// ── Confidence ratio: behavioral vs bootstrapped, across all logged recs ──
$confidenceStats = $pdo->query("
    SELECT confidence, COUNT(*) as cnt
    FROM ml_recommendation_log
    GROUP BY confidence
")->fetchAll(PDO::FETCH_KEY_PAIR);
$behavioralCount   = (int)($confidenceStats['behavioral'] ?? 0);
$bootstrappedCount = (int)($confidenceStats['bootstrapped'] ?? 0);
$totalConfidence   = $behavioralCount + $bootstrappedCount;

// ── Recommendations shown vs rentals made, by occasion (proxy window) ──
// LEFT JOIN on saree_id + a 7-day window after the recommendation was
// logged — a rough proxy for "did a rental follow this recommendation
// soon after", not a tracked click-through (that would need its own
// click-logging endpoint, out of scope for this view).
$conversionByOccasion = $pdo->query("
    SELECT
        l.context_occasion,
        COUNT(DISTINCT l.id) AS times_recommended,
        COUNT(DISTINCT r.id) AS rentals_within_7days
    FROM ml_recommendation_log l
    LEFT JOIN rentals r
        ON r.saree_id = l.saree_id
        AND r.created_at >= l.created_at
        AND r.created_at <= DATE_ADD(l.created_at, INTERVAL 7 DAY)
    WHERE l.context_occasion IS NOT NULL
    GROUP BY l.context_occasion
    ORDER BY times_recommended DESC
")->fetchAll();

// ── Most-recommended sarees (top 5) ─────────────────────────────────────
$topRecommended = $pdo->query("
    SELECT s.name, COUNT(l.id) as times_shown
    FROM ml_recommendation_log l
    JOIN sarees s ON s.id = l.saree_id
    GROUP BY l.saree_id
    ORDER BY times_shown DESC
    LIMIT 5
")->fetchAll();

// ── Recent log entries (last 15), for a raw activity view ───────────────
$recentLogs = $pdo->query("
    SELECT l.*, s.name as saree_name
    FROM ml_recommendation_log l
    JOIN sarees s ON s.id = l.saree_id
    ORDER BY l.created_at DESC
    LIMIT 15
")->fetchAll();

// ── Model metadata (trained_at, real vs bootstrap label counts, NDCG) ──
$modelMetaPath = __DIR__ . '/../ml_service/model_metadata.json';
$modelMeta = null;
if (file_exists($modelMetaPath)) {
    $modelMeta = json_decode(file_get_contents($modelMetaPath), true);
}

// ── ML service health check (best-effort, short timeout) ───────────────
$mlServiceUrl = getenv('ML_SERVICE_URL') ?: 'http://127.0.0.1:8001';
$mlServiceStatus = 'offline';
$ch = curl_init(rtrim($mlServiceUrl, '/') . '/health');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT_MS => 600,
    CURLOPT_CONNECTTIMEOUT_MS => 600,
]);
$healthResponse = curl_exec($ch);
$healthHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($healthResponse !== false && $healthHttpCode === 200) {
    $healthData = json_decode($healthResponse, true);
    $mlServiceStatus = ($healthData['model_loaded'] ?? false) ? 'online_model_loaded' : 'online_content_only';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ML Insights — VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ── ADMIN LAYOUT ── */
        .admin-wrap {
            display: grid;
            grid-template-columns: 220px 1fr;
            min-height: calc(100vh - 70px);
            background: #F5F0EA;
            gap: 0;
        }

        /* ─── SIDEBAR ─── */
        .admin-sidebar {
            background: #2C1810;
            padding: 0;
            border-right: none;
            min-height: calc(100vh - 70px);
            position: sticky;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }
        .admin-sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .admin-sidebar::-webkit-scrollbar-thumb {
            background: #C9A84C;
            border-radius: 4px;
        }

        .admin-sidebar .sidebar-brand {
            padding: 24px 24px 20px;
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 700;
            color: #C9A84C;
            letter-spacing: 2px;
            border-bottom: 1px solid rgba(201,168,76,0.15);
            margin-bottom: 8px;
            background: rgba(201,168,76,0.05);
        }
        .admin-sidebar .sidebar-brand span {
            color: #8A6A5A;
            font-size: 10px;
            letter-spacing: 3px;
            display: block;
            font-weight: 400;
            font-family: 'DM Sans', sans-serif;
            margin-top: 4px;
        }

        .admin-sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 24px;
            color: #B8A090;
            text-decoration: none;
            font-size: 13px;
            font-weight: 400;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            position: relative;
        }
        .admin-sidebar a:hover {
            color: #F5F0EA;
            background: rgba(201,168,76,0.08);
        }
        .admin-sidebar a.active {
            color: #F5F0EA;
            border-left-color: #C9A84C;
            background: rgba(201,168,76,0.12);
            font-weight: 500;
        }
        .admin-sidebar a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: #C9A84C;
        }
        .admin-sidebar a svg {
            flex-shrink: 0;
            opacity: 0.6;
        }
        .admin-sidebar a:hover svg,
        .admin-sidebar a.active svg {
            opacity: 1;
        }
        .admin-sidebar .sidebar-divider {
            height: 1px;
            background: rgba(201,168,76,0.08);
            margin: 8px 24px;
        }
        .admin-sidebar .sidebar-footer {
            padding: 16px 24px;
            font-size: 11px;
            color: #6A5A4A;
            border-top: 1px solid rgba(201,168,76,0.08);
            margin-top: 8px;
        }

        /* ─── MAIN CONTENT ─── */
        .admin-content {
            padding: 28px 32px;
            background: #F5F0EA;
        }

        .admin-title {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            color: #2C1810;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 1px solid #E8DDD2;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 20px 22px;
            box-shadow: 0 2px 8px rgba(44,24,16,0.04);
        }

        .stat-number {
            font-size: 28px;
            font-weight: 700;
            color: #6B1F2A;
        }

        .stat-label {
            font-size: 12px;
            color: #8A7A6A;
            margin-top: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Page-specific additions only */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-top: 10px;
        }
        .chart-card {
            background: #FDFBF9;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px;
        }
        .chart-card.full-width {
            grid-column: span 2;
        }
        .chart-title {
            font-size: 16px;
            font-weight: 600;
            color: #6B1F2A;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 2px solid #EDE5DB;
        }
        canvas {
            max-height: 280px;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pill.online { background: #E8F5E9; color: #166534; }
        .status-pill.content-only { background: #FFF8E7; color: #B45309; }
        .status-pill.offline { background: #FDE8E8; color: #DC2626; }
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
            display: inline-block;
        }

        .metadata-card {
            background: #FDFBF9;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .confidence-bar-wrap {
            background: #F0ECE6;
            border-radius: 20px;
            height: 28px;
            overflow: hidden;
            display: flex;
            margin: 14px 0 10px;
        }
        .confidence-bar-segment {
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            color: #fff;
            white-space: nowrap;
        }
        .confidence-bar-segment.behavioral { background: #166534; }
        .confidence-bar-segment.bootstrapped { background: #B45309; }
        .confidence-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            font-size: 12px;
            color: #7A5C4A;
        }
        .confidence-legend .dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .confidence-legend .dot.behavioral { background: #166534; }
        .confidence-legend .dot.bootstrapped { background: #B45309; }

        .metadata-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-top: 4px;
        }
        .metadata-item .label {
            font-size: 11px;
            color: #7A5C4A;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .metadata-item .value {
            font-size: 16px;
            font-weight: 700;
            color: #4A3728;
            margin-top: 2px;
        }
        .metadata-note {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px solid #EDE5DB;
            font-size: 12.5px;
            color: #7A5C4A;
            line-height: 1.6;
            font-style: italic;
        }

        .ml-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .ml-table th {
            text-align: left;
            padding: 10px 14px;
            background: #FAF6F0;
            font-weight: 600;
            color: #5A4A3A;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #E8DCCC;
        }
        .ml-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #F0ECE6;
            color: #2C1810;
        }
        .ml-table tr:last-child td { border-bottom: none; }

        .served-badge, .confidence-tag {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .served-badge.ml { background: #E3F0FF; color: #1D4ED8; }
        .served-badge.fallback { background: #F0ECE6; color: #5A4A3A; }
        .confidence-tag.behavioral { background: #E8F5E9; color: #166534; }
        .confidence-tag.bootstrapped { background: #FFF8E7; color: #B45309; }

        .empty-note {
            text-align: center;
            padding: 36px 16px;
            color: #8A7A6A;
            font-size: 13px;
        }

        @media (max-width: 1024px) {
            .admin-wrap {
                grid-template-columns: 1fr;
            }
            .admin-sidebar {
                display: flex;
                overflow-x: auto;
                padding: 8px 16px;
                gap: 2px;
                border-right: none;
                border-bottom: 1px solid rgba(201,168,76,0.15);
                background: #2C1810;
                min-height: auto;
                height: auto;
                position: static;
                top: 0;
            }
            .admin-sidebar .sidebar-brand {
                display: none;
            }
            .admin-sidebar a {
                white-space: nowrap;
                border-left: none;
                border-bottom: 3px solid transparent;
                padding: 10px 16px;
                font-size: 12px;
            }
            .admin-sidebar a.active {
                border-bottom-color: #C9A84C;
                border-left: none;
            }
            .admin-sidebar a.active::before {
                display: none;
            }
            .admin-sidebar .sidebar-divider,
            .admin-sidebar .sidebar-footer {
                display: none;
            }
            .admin-content {
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .chart-grid { grid-template-columns: 1fr; }
            .chart-card.full-width { grid-column: span 1; }
            .metadata-grid { grid-template-columns: repeat(2, 1fr); }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .admin-content {
                padding: 16px;
            }
            .admin-title {
                font-size: 22px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .admin-content {
                padding: 12px;
            }
            .admin-title {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-wrap">

    <!-- ─── SIDEBAR ─── -->
    <?php 
    // Set active page for sidebar
    $admin_active = 'ml_insights';
    include_once __DIR__ . '/../includes/admin_sidebar.php'; 
    ?>

    <!-- ─── MAIN CONTENT ─── -->
    <main class="admin-content">

        <h1 class="admin-title">ML Insights — VASTRA-Vision</h1>

        <!-- ── Live service status ── -->
        <p style="margin-bottom: 24px;">
            Service status:
            <?php if ($mlServiceStatus === 'online_model_loaded'): ?>
                <span class="status-pill online"><span class="status-dot"></span> Online — model loaded</span>
            <?php elseif ($mlServiceStatus === 'online_content_only'): ?>
                <span class="status-pill content-only"><span class="status-dot"></span> Online — content-only (no trained model loaded)</span>
            <?php else: ?>
                <span class="status-pill offline"><span class="status-dot"></span> Offline — site is using rule-based fallback</span>
            <?php endif; ?>
        </p>

        <!-- ── Stats ── -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $mlServeRatePct ?>%</div>
                <div class="stat-label">ML Serve Rate (30 days)</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $avgLatencyMs !== null ? $avgLatencyMs . 'ms' : '—' ?></div>
                <div class="stat-label">Avg ML Latency</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalServed ?></div>
                <div class="stat-label">Recommendations Logged (30 days)</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $fallbackServedCount ?></div>
                <div class="stat-label">Served by Fallback (30 days)</div>
            </div>
        </div>

        <!-- ── Confidence breakdown (the honesty disclosure, front and center) ── -->
        <div class="metadata-card">
            <div class="chart-title" style="margin-bottom:4px;">Recommendation Confidence — All-Time</div>
            <?php if ($totalConfidence > 0): ?>
                <?php
                    $behavioralPct = round(($behavioralCount / $totalConfidence) * 100, 1);
                    $bootstrappedPct = 100 - $behavioralPct;
                ?>
                <div class="confidence-bar-wrap">
                    <?php if ($behavioralPct > 0): ?>
                        <div class="confidence-bar-segment behavioral" style="width:<?= $behavioralPct ?>%;"><?= $behavioralPct ?>%</div>
                    <?php endif; ?>
                    <?php if ($bootstrappedPct > 0): ?>
                        <div class="confidence-bar-segment bootstrapped" style="width:<?= $bootstrappedPct ?>%;"><?= $bootstrappedPct ?>%</div>
                    <?php endif; ?>
                </div>
                <div class="confidence-legend">
                    <span><span class="dot behavioral"></span>Behavioral (<?= $behavioralCount ?> recs) — backed by real rentals, reviews, or wishlist activity</span>
                    <span><span class="dot bootstrapped"></span>Bootstrapped (<?= $bootstrappedCount ?> recs) — backed by documented domain rules, not yet by real interaction data</span>
                </div>
            <?php else: ?>
                <div class="empty-note">No recommendations logged yet.</div>
            <?php endif; ?>
        </div>

        <!-- ── Model metadata (trained_at, label counts, NDCG) ── -->
        <div class="metadata-card">
            <div class="chart-title" style="margin-bottom:4px;">Current Model</div>
            <?php if ($modelMeta): ?>
                <div class="metadata-grid">
                    <div class="metadata-item">
                        <div class="label">Version</div>
                        <div class="value"><?= htmlspecialchars($modelMeta['version'] ?? '—') ?></div>
                    </div>
                    <div class="metadata-item">
                        <div class="label">Trained At</div>
                        <div class="value" style="font-size:13px;"><?= htmlspecialchars(substr($modelMeta['trained_at'] ?? '—', 0, 16)) ?></div>
                    </div>
                    <div class="metadata-item">
                        <div class="label">Training Rows</div>
                        <div class="value"><?= (int)($modelMeta['total_rows'] ?? 0) ?></div>
                    </div>
                    <div class="metadata-item">
                        <div class="label">Catalog Size</div>
                        <div class="value"><?= (int)($modelMeta['catalog_size'] ?? 0) ?> sarees</div>
                    </div>
                    <div class="metadata-item">
                        <div class="label">Real (Behavioral) Labels</div>
                        <div class="value"><?= (int)($modelMeta['real_label_count'] ?? 0) ?></div>
                    </div>
                    <div class="metadata-item">
                        <div class="label">Bootstrapped Labels</div>
                        <div class="value"><?= (int)($modelMeta['bootstrap_label_count'] ?? 0) ?></div>
                    </div>
                    <div class="metadata-item">
                        <div class="label">NDCG@5 (Content-Only)</div>
                        <div class="value"><?= htmlspecialchars((string)($modelMeta['ndcg_at_5_content_only_baseline'] ?? '—')) ?></div>
                    </div>
                    <div class="metadata-item">
                        <div class="label">NDCG@5 (Content + Model)</div>
                        <div class="value"><?= htmlspecialchars((string)($modelMeta['ndcg_at_5_content_plus_model'] ?? '—')) ?></div>
                    </div>
                </div>
                <?php if (!empty($modelMeta['note'])): ?>
                    <div class="metadata-note">ℹ️ <?= htmlspecialchars($modelMeta['note']) ?></div>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-note">model_metadata.json not found — train the model first (py model\train.py).</div>
            <?php endif; ?>
        </div>

        <!-- ── Charts ── -->
        <div class="chart-grid">
            <div class="chart-card full-width">
                <div class="chart-title">Recommendations Shown vs. Rentals Within 7 Days, by Occasion</div>
                <?php if (!empty($conversionByOccasion)): ?>
                    <canvas id="conversionChart"></canvas>
                <?php else: ?>
                    <div class="empty-note">No occasion-tagged recommendations logged yet.</div>
                <?php endif; ?>
            </div>

            <div class="chart-card">
                <div class="chart-title">Most Frequently Recommended Sarees</div>
                <?php if (!empty($topRecommended)): ?>
                    <canvas id="topRecChart"></canvas>
                <?php else: ?>
                    <div class="empty-note">No recommendations logged yet.</div>
                <?php endif; ?>
            </div>

            <div class="chart-card">
                <div class="chart-title">ML vs Fallback (30 days)</div>
                <?php if ($totalServed > 0): ?>
                    <canvas id="servedByChart"></canvas>
                <?php else: ?>
                    <div class="empty-note">No recommendations logged in the last 30 days.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ── Recent activity log ── -->
        <div class="chart-card full-width" style="margin-top:25px;">
            <div class="chart-title">Recent Recommendation Activity</div>
            <?php if (!empty($recentLogs)): ?>
                <div style="overflow-x:auto;">
                    <table class="ml-table">
                        <thead>
                            <tr>
                                <th>Saree</th>
                                <th>Occasion</th>
                                <th>Served By</th>
                                <th>Confidence</th>
                                <th>Score</th>
                                <th>Latency</th>
                                <th>When</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentLogs as $log): ?>
                                <tr>
                                    <td><?= htmlspecialchars($log['saree_name']) ?></td>
                                    <td><?= htmlspecialchars($log['context_occasion'] ?? '—') ?></td>
                                    <td><span class="served-badge <?= $log['served_by'] ?>"><?= htmlspecialchars($log['served_by']) ?></span></td>
                                    <td><span class="confidence-tag <?= $log['confidence'] ?>"><?= htmlspecialchars($log['confidence']) ?></span></td>
                                    <td><?= $log['score'] !== null ? number_format((float)$log['score'], 4) : '—' ?></td>
                                    <td><?= $log['latency_ms'] !== null ? $log['latency_ms'] . 'ms' : '—' ?></td>
                                    <td><?= htmlspecialchars(date('d M, H:i', strtotime($log['created_at']))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-note">No activity logged yet. Browse a product page or use "Recommended for You" on the browse page to generate log entries.</div>
            <?php endif; ?>
        </div>

    </main>
</div>

<?php include '../includes/footer.php'; ?>

<script>
<?php if (!empty($conversionByOccasion)): ?>
const ctxConv = document.getElementById('conversionChart').getContext('2d');
new Chart(ctxConv, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($conversionByOccasion, 'context_occasion')) ?>,
        datasets: [
            {
                label: 'Times Recommended',
                data: <?= json_encode(array_map('intval', array_column($conversionByOccasion, 'times_recommended'))) ?>,
                backgroundColor: '#C9A84C',
                borderRadius: 6
            },
            {
                label: 'Rentals Within 7 Days',
                data: <?= json_encode(array_map('intval', array_column($conversionByOccasion, 'rentals_within_7days'))) ?>,
                backgroundColor: '#6B1F2A',
                borderRadius: 6
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } }
    }
});
<?php endif; ?>

<?php if (!empty($topRecommended)): ?>
const ctxTop = document.getElementById('topRecChart').getContext('2d');
new Chart(ctxTop, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($topRecommended, 'name')) ?>,
        datasets: [{
            label: 'Times Shown',
            data: <?= json_encode(array_map('intval', array_column($topRecommended, 'times_shown'))) ?>,
            backgroundColor: '#8B2F3F',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        indexAxis: 'y',
        plugins: { legend: { display: false } }
    }
});
<?php endif; ?>

<?php if ($totalServed > 0): ?>
const ctxServed = document.getElementById('servedByChart').getContext('2d');
new Chart(ctxServed, {
    type: 'doughnut',
    data: {
        labels: ['ML', 'Fallback'],
        datasets: [{
            data: [<?= $mlServedCount ?>, <?= $fallbackServedCount ?>],
            backgroundColor: ['#1D4ED8', '#8A7A6A']
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'bottom' } }
    }
});
<?php endif; ?>
</script>

</body>
</html>