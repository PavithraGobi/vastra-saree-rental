<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Get stats
$totalSarees = $pdo->query("SELECT COUNT(*) FROM sarees")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalRentals = $pdo->query("SELECT COUNT(*) FROM rentals")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(rental_amount), 0) FROM rentals")->fetchColumn();

// Current month stats
$currentMonth = date('m');
$currentYear = date('Y');
$monthlyRevenue = $pdo->prepare("SELECT COALESCE(SUM(rental_amount), 0) FROM rentals WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
$monthlyRevenue->execute([$currentMonth, $currentYear]);
$monthlyRevenue = $monthlyRevenue->fetchColumn();

$monthlyBookings = $pdo->prepare("SELECT COUNT(*) FROM rentals WHERE MONTH(created_at) = ? AND YEAR(created_at) = ?");
$monthlyBookings->execute([$currentMonth, $currentYear]);
$monthlyBookings = $monthlyBookings->fetchColumn();

// Status breakdown
$pending = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'pending'")->fetchColumn();
$approved = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'approved'")->fetchColumn();
$completed = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'completed'")->fetchColumn();
$cancelled = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'cancelled'")->fetchColumn();

// Recent rentals
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, s.name as saree_name 
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN sarees s ON r.saree_id = s.id 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$recentRentals = $stmt->fetchAll();

// Top 5 popular sarees
$popularSarees = $pdo->query("
    SELECT s.name, COUNT(r.id) as count 
    FROM rentals r 
    JOIN sarees s ON r.saree_id = s.id 
    GROUP BY s.id 
    ORDER BY count DESC 
    LIMIT 5
")->fetchAll();

// Monthly data for chart (last 6 months) — single grouped query instead of 6 separate calls
$rawMonthly = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COALESCE(SUM(rental_amount),0) AS revenue
    FROM rentals
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym
")->fetchAll(PDO::FETCH_KEY_PAIR);

$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $monthlyData[] = [
        'month' => date('M', strtotime("-$i months")),
        'revenue' => (float)($rawMonthly[$ym] ?? 0)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
        }
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #6B1F2A;
        }
        .stat-label {
            font-size: 14px;
            color: #7A5C4A;
            margin-top: 5px;
        }
        .analytics-row {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }
        .analytics-card {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px;
        }
        .analytics-title {
            font-size: 16px;
            font-weight: 600;
            color: #4A3728;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #E8DCCC;
        }
        .status-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            text-align: center;
        }
        .status-item {
            padding: 12px;
            border-radius: 8px;
        }
        .status-pending { background: #FFF3E0; color: #E67E22; }
        .status-approved { background: #E8F5E9; color: #2E7D32; }
        .status-completed { background: #E3F2FD; color: #1565C0; }
        .status-cancelled { background: #FFEBEE; color: #C62828; }
        .status-number {
            font-size: 24px;
            font-weight: bold;
        }
        .status-label {
            font-size: 11px;
            margin-top: 5px;
        }
        .popular-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .popular-list li {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #E8DCCC;
        }
        .popular-list li:last-child {
            border-bottom: none;
        }
        .popular-name {
            font-weight: 500;
            color: #4A3728;
        }
        .popular-count {
            color: #6B1F2A;
            font-weight: bold;
        }
        .monthly-value {
            font-size: 28px;
            font-weight: bold;
            color: #6B1F2A;
        }
        .monthly-label {
            font-size: 12px;
            color: #7A5C4A;
        }
        .status-pending-text { color: #E67E22; font-weight: 600; }
        .status-approved-text { color: #2E7D32; font-weight: 600; }
        .status-completed-text { color: #1565C0; font-weight: 600; }
        .status-cancelled-text { color: #C62828; font-weight: 600; }
        .chart-container {
            margin-top: 15px;
        }
        canvas {
            max-height: 250px;
        }
        .view-all-link {
            font-size: 12px;
            color: #6B1F2A;
            text-decoration: none;
        }
        .view-all-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="/vastra/admin/dashboard.php" class="active">📊 Dashboard</a>
      <a href="/vastra/admin/contact-messages.php">✉️ Messages</a>
        <a href="/vastra/admin/manage-products.php">🥻 Sarees</a>
        <a href="/vastra/admin/add-product.php">➕ Add Saree</a>
        <a href="/vastra/admin/orders.php">📦 Orders</a>
        <a href="/vastra/admin/users.php">👥 Users</a>
        <a href="/vastra/admin/calendar-view.php">📅 Calendar</a>
        <a href="/vastra/admin/return-management.php">🔄 Returns</a>
        <a href="/vastra/admin/rental-reports.php">📋 Reports</a>
        <a href="/vastra/admin/coupons.php">🎟️ Coupons</a>
        <a href="/vastra/admin/analytics.php">📈 Analytics</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">Dashboard</h1>

        <!-- Main Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $totalSarees ?></div>
                <div class="stat-label">Total Sarees</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalUsers ?></div>
                <div class="stat-label">Registered Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalRentals ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">₹<?= number_format($totalRevenue) ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
        </div>

        <!-- Analytics Row 1 -->
        <div class="analytics-row">
            <!-- This Month Stats -->
            <div class="analytics-card">
                <div class="analytics-title">📅 This Month</div>
                <div style="display: flex; justify-content: space-around; text-align: center;">
                    <div>
                        <div class="monthly-value">₹<?= number_format($monthlyRevenue) ?></div>
                        <div class="monthly-label">Revenue</div>
                    </div>
                    <div>
                        <div class="monthly-value"><?= $monthlyBookings ?></div>
                        <div class="monthly-label">Bookings</div>
                    </div>
                </div>
            </div>

            <!-- Popular Sarees -->
            <div class="analytics-card">
                <div class="analytics-title" style="display: flex; justify-content: space-between;">
                    <span>⭐ Most Popular Sarees</span>
                    <a href="/vastra/admin/analytics.php" class="view-all-link">View All →</a>
                </div>
                <?php if (empty($popularSarees)): ?>
                    <p style="color: #999; text-align: center; padding: 20px;">No data yet</p>
                <?php else: ?>
                    <ul class="popular-list">
                        <?php foreach ($popularSarees as $s): ?>
                            <li>
                                <span class="popular-name"><?= htmlspecialchars($s['name']) ?></span>
                                <span class="popular-count"><?= $s['count'] ?> bookings</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Analytics Row 2 - Booking Status & Revenue Chart -->
        <div class="analytics-row">
            <!-- Booking Status -->
            <div class="analytics-card">
                <div class="analytics-title">📊 Booking Status</div>
                <div class="status-grid">
                    <div class="status-item status-pending">
                        <div class="status-number"><?= $pending ?></div>
                        <div class="status-label">Pending</div>
                    </div>
                    <div class="status-item status-approved">
                        <div class="status-number"><?= $approved ?></div>
                        <div class="status-label">Approved</div>
                    </div>
                    <div class="status-item status-completed">
                        <div class="status-number"><?= $completed ?></div>
                        <div class="status-label">Completed</div>
                    </div>
                    <div class="status-item status-cancelled">
                        <div class="status-number"><?= $cancelled ?></div>
                        <div class="status-label">Cancelled</div>
                    </div>
                </div>
            </div>

            <!-- Revenue Chart -->
            <div class="analytics-card">
                <div class="analytics-title" style="display: flex; justify-content: space-between;">
                    <span>📈 Last 6 Months Revenue</span>
                    <a href="/vastra/admin/analytics.php" class="view-all-link">View Details →</a>
                </div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Rentals -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2>Recent Bookings</h2>
                <a href="/vastra/admin/orders.php">View All →</a>
            </div>

            <?php if (empty($recentRentals)): ?>
                <p style="padding: 40px; text-align: center; color: #999;">No bookings yet.</p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Saree</th>
                                <th>Dates</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentRentals as $r): ?>
                                <tr>
                                    <td>#<?= $r['id'] ?></td>
                                    <td><?= htmlspecialchars($r['user_name']) ?></td>
                                    <td><?= htmlspecialchars($r['saree_name']) ?></td>
                                    <td><?= date('d M', strtotime($r['rental_from'])) ?> → <?= date('d M Y', strtotime($r['rental_to'])) ?></td>
                                    <td>₹<?= number_format($r['total_amount']) ?></td>
                                    <td class="status-<?= $r['status'] ?>-text"><?= ucfirst($r['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
// Revenue Chart
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($monthlyData, 'month')) ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?= json_encode(array_column($monthlyData, 'revenue')) ?>,
            backgroundColor: 'rgba(107,31,42,0.1)',
            borderColor: '#6B1F2A',
            borderWidth: 2,
            pointBackgroundColor: '#C9A84C',
            pointBorderColor: '#6B1F2A',
            pointRadius: 4,
            pointHoverRadius: 6,
            tension: 0.3,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'top',
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return '₹' + context.raw.toLocaleString('en-IN');
                    }
                }
            }
        },
        scales: {
            y: {
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString('en-IN');
                    }
                }
            }
        }
    }
});
</script>

</body>
</html>