<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/validation.php';
requireAdmin();

$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date   = $_GET['to_date'] ?? date('Y-m-t');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from_date)) {
    $from_date = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to_date)) {
    $to_date = date('Y-m-t');
}

$fromDt = $from_date . ' 00:00:00';
$toDt   = date('Y-m-d', strtotime($to_date . ' +1 day')) . ' 00:00:00';

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 50;
$offset  = ($page - 1) * $perPage;

if (isset($_GET['export'])) {
    $stmt = $pdo->prepare("
        SELECT r.*, u.name as user_name, u.email, s.name as saree_name
        FROM rentals r
        JOIN users u ON r.user_id = u.id
        JOIN sarees s ON r.saree_id = s.id
        WHERE r.created_at >= ? AND r.created_at < ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$fromDt, $toDt]);
    $exportRows = $stmt->fetchAll();

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="rental-report-' . $from_date . '-to-' . $to_date . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Customer', 'Email', 'Saree', 'From', 'To', 'Amount', 'Status', 'Booked On']);
    foreach ($exportRows as $r) {
        fputcsv($out, [
            $r['id'], $r['user_name'], $r['email'], $r['saree_name'],
            $r['rental_from'], $r['rental_to'], $r['total_amount'],
            $r['status'], $r['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE created_at >= ? AND created_at < ?");
$countStmt->execute([$fromDt, $toDt]);
$totalRentals = (int)$countStmt->fetchColumn();
$totalPages   = max(1, (int)ceil($totalRentals / $perPage));

$stmt = $pdo->prepare("
    SELECT r.*, u.name as user_name, u.email, s.name as saree_name, s.price_per_day
    FROM rentals r
    JOIN users u ON r.user_id = u.id
    JOIN sarees s ON r.saree_id = s.id
    WHERE r.created_at >= ? AND r.created_at < ?
    ORDER BY r.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
");
$stmt->execute([$fromDt, $toDt]);
$rentals = $stmt->fetchAll();

$summaryStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(total_amount), 0) AS revenue,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_cnt,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_cnt
    FROM rentals
    WHERE created_at >= ? AND created_at < ?
");
$summaryStmt->execute([$fromDt, $toDt]);
$summary        = $summaryStmt->fetch();
$totalRevenue   = (float)($summary['revenue'] ?? 0);
$pendingCount   = (int)($summary['pending_cnt'] ?? 0);
$completedCount = (int)($summary['completed_cnt'] ?? 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rental Reports - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        .filter-bar {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
        }
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .filter-group label {
            font-size: 12px;
            font-weight: 600;
            color: #4A3728;
        }
        .filter-group input {
            padding: 8px 12px;
            border: 1px solid #E8DCCC;
            border-radius: 6px;
        }
        .btn-filter {
            background: #6B1F2A;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-export {
            background: #4A3728;
            color: white;
            padding: 8px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }
        .summary-card {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 15px;
            text-align: center;
        }
        .summary-number {
            font-size: 28px;
            font-weight: bold;
            color: #6B1F2A;
        }
        .summary-label {
            font-size: 12px;
            color: #7A5C4A;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="<?= url("admin/dashboard.php") ?>">📊 Dashboard</a>
       <a href="<?= url("admin/contact-messages.php") ?>">✉️ Messages</a>
        <a href="<?= url("admin/manage-products.php") ?>">🥻 Sarees</a>
        <a href="<?= url("admin/add-product.php") ?>">➕ Add Saree</a>
        <a href="<?= url("admin/orders.php") ?>">📦 Orders</a>
        <a href="<?= url("admin/users.php") ?>">👥 Users</a>
            <a href="<?= url("admin/calendar-view.php") ?>">📅 Calendar</a>
        <a href="<?= url("admin/return-management.php") ?>">🔄 Returns</a>
        <a href="<?= url("admin/rental-reports.php") ?>">📋 Reports</a>
        <a href="<?= url("admin/coupons.php") ?>">🎟️ Coupons</a>
        <a href="<?= url("admin/rental-reports.php") ?>" class="active">📋 Reports</a>
        <a href="<?= url("index.php") ?>">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">📋 Rental Reports</h1>

        <!-- Filter -->
        <div class="filter-bar">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>From Date</label>
                    <input type="date" name="from_date" value="<?= htmlspecialchars($from_date) ?>">
                </div>
                <div class="filter-group">
                    <label>To Date</label>
                    <input type="date" name="to_date" value="<?= htmlspecialchars($to_date) ?>">
                </div>
                <button type="submit" class="btn-filter">Apply Filter</button>
                <a href="?from_date=<?= date('Y-m-01') ?>&to_date=<?= date('Y-m-t') ?>" class="btn-filter" style="background:#999;">This Month</a>
            </form>
        </div>

        <!-- Summary -->
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-number"><?= $totalRentals ?></div>
                <div class="summary-label">Total Rentals</div>
            </div>
            <div class="summary-card">
                <div class="summary-number">₹<?= number_format($totalRevenue) ?></div>
                <div class="summary-label">Total Revenue</div>
            </div>
            <div class="summary-card">
                <div class="summary-number"><?= $pendingCount ?></div>
                <div class="summary-label">Pending</div>
            </div>
            <div class="summary-card">
                <div class="summary-number"><?= $completedCount ?></div>
                <div class="summary-label">Completed</div>
            </div>
        </div>

        <!-- Export Button -->
        <div style="text-align: right; margin-bottom: 20px;">
            <a href="?export=1&amp;from_date=<?= urlencode($from_date) ?>&amp;to_date=<?= urlencode($to_date) ?>" class="btn-export">📥 Export to CSV</a>
        </div>

        <!-- Reports Table -->
        <div class="admin-card">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Customer</th>
                            <th>Saree</th>
                            <th>Rental Dates</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Booked On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rentals)): ?>
                            <tr><td colspan="7" style="text-align:center; padding:40px;">No rentals found for this period.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rentals as $r): ?>
                                <tr>
                                    <td>#<?= $r['id'] ?></td>
                                    <td><?= htmlspecialchars($r['user_name']) ?> <br><small><?= htmlspecialchars($r['email']) ?></small></td>
                                    <td><?= htmlspecialchars($r['saree_name']) ?></td>
                                    <td><?= date('d M Y', strtotime($r['rental_from'])) ?> → <?= date('d M Y', strtotime($r['rental_to'])) ?></td>
                                    <td>₹<?= number_format($r['total_amount']) ?></td>
                                    <td><span class="status-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                                    <td><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($totalPages > 1): ?>
        <div style="display:flex; gap:8px; justify-content:center; margin-top:20px; flex-wrap:wrap;">
            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <a href="?from_date=<?= urlencode($from_date) ?>&amp;to_date=<?= urlencode($to_date) ?>&amp;page=<?= $p ?>"
                   style="padding:8px 14px; border:1px solid #E8DCCC; border-radius:6px; text-decoration:none; color:<?= $p === $page ? '#fff' : '#333' ?>; background:<?= $p === $page ? '#6B1F2A' : '#fff' ?>;">
                    <?= $p ?>
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </main>
</div>

</body>
</html>