<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Get date range filter
$from_date = $_GET['from_date'] ?? date('Y-m-01');
$to_date = $_GET['to_date'] ?? date('Y-m-t');

// Get filtered rentals
$stmt = $pdo->prepare("
    SELECT r.*, u.name as user_name, u.email, s.name as saree_name, s.price_per_day
    FROM rentals r
    JOIN users u ON r.user_id = u.id
    JOIN sarees s ON r.saree_id = s.id
    WHERE DATE(r.created_at) BETWEEN ? AND ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$from_date, $to_date]);
$rentals = $stmt->fetchAll();

// Calculate totals
$totalRentals = count($rentals);
$totalRevenue = array_sum(array_column($rentals, 'total_amount'));
$pendingCount = count(array_filter($rentals, fn($r) => $r['status'] == 'pending'));
$completedCount = count(array_filter($rentals, fn($r) => $r['status'] == 'completed'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rental Reports - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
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
        <a href="/vastra/admin/dashboard.php">📊 Dashboard</a>
       <a href="/vastra/admin/contact-messages.php">✉️ Messages</a>
        <a href="/vastra/admin/manage-products.php">🥻 Sarees</a>
        <a href="/vastra/admin/add-product.php">➕ Add Saree</a>
        <a href="/vastra/admin/orders.php">📦 Orders</a>
        <a href="/vastra/admin/users.php">👥 Users</a>
            <a href="/vastra/admin/calendar-view.php">📅 Calendar</a>
        <a href="/vastra/admin/return-management.php">🔄 Returns</a>
        <a href="/vastra/admin/rental-reports.php">📋 Reports</a>
        <a href="/vastra/admin/coupons.php">🎟️ Coupons</a>
        <a href="/vastra/admin/rental-reports.php" class="active">📋 Reports</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">📋 Rental Reports</h1>

        <!-- Filter -->
        <div class="filter-bar">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>From Date</label>
                    <input type="date" name="from_date" value="<?= $from_date ?>">
                </div>
                <div class="filter-group">
                    <label>To Date</label>
                    <input type="date" name="to_date" value="<?= $to_date ?>">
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
            <a href="?export=1&from_date=<?= $from_date ?>&to_date=<?= $to_date ?>" class="btn-export">📥 Export to CSV</a>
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
                            <tr><td colspan="7" style="text-align:center; padding:40px;">No rentals found for this period.</td><ee
                        <?php else: ?>
                            <?php foreach ($rentals as $r): ?>
                                <tr>
                                    <td>#<?= $r['id'] ?></td>
                                    <td><?= htmlspecialchars($r['user_name']) ?> <br><small><?= $r['email'] ?></small></td>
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
    </main>
</div>

</body>
</html>