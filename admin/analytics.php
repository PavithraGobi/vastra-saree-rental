<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Get current year data
$currentYear = date('Y');

// Monthly revenue
$stmt = $pdo->prepare("
    SELECT 
        MONTH(created_at) as month,
        SUM(total_amount) as revenue,
        COUNT(*) as bookings
    FROM rentals
    WHERE YEAR(created_at) = ? AND status = 'completed'
    GROUP BY MONTH(created_at)
    ORDER BY month
");
$stmt->execute([$currentYear]);
$monthlyData = $stmt->fetchAll();

// Most popular sarees
$popular = $pdo->query("
    SELECT s.name, COUNT(r.id) as count
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    GROUP BY s.id
    ORDER BY count DESC
    LIMIT 5
")->fetchAll();

// Occasion wise bookings
$occasionData = $pdo->query("
    SELECT s.occasion, COUNT(r.id) as count
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    GROUP BY s.occasion
    ORDER BY count DESC
")->fetchAll();

// Payment methods
$paymentData = $pdo->query("
    SELECT payment_method, COUNT(*) as count
    FROM rentals
    WHERE payment_method IS NOT NULL
    GROUP BY payment_method
")->fetchAll();

// Total stats
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM rentals WHERE status = 'completed'")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM rentals")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$totalSarees = $pdo->query("SELECT COUNT(*) FROM sarees")->fetchColumn();

// Month names
$monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$revenueData = array_fill(0, 12, 0);
$bookingData = array_fill(0, 12, 0);

foreach ($monthlyData as $d) {
    $revenueData[$d['month'] - 1] = (float)$d['revenue'];
    $bookingData[$d['month'] - 1] = (int)$d['bookings'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Analytics - VASTRA Admin</title>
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
            font-size: 28px;
            font-weight: bold;
            color: #6B1F2A;
        }
        .stat-label {
            font-size: 13px;
            color: #7A5C4A;
            margin-top: 5px;
        }
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-top: 25px;
        }
        .chart-card {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 20px;
        }
        .chart-card.full-width {
            grid-column: span 2;
        }
        .chart-title {
            font-size: 18px;
            font-weight: 600;
            color: #4A3728;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #E8DCCC;
        }
        canvas {
            max-height: 300px;
        }
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .chart-grid {
                grid-template-columns: 1fr;
            }
            .chart-card.full-width {
                grid-column: span 1;
            }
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
        <a href="/vastra/admin/analytics.php" class="active">📈 Analytics</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">📈 Analytics Dashboard</h1>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">₹<?= number_format($totalRevenue) ?></div>
                <div class="stat-label">Total Revenue</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalBookings ?></div>
                <div class="stat-label">Total Bookings</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalUsers ?></div>
                <div class="stat-label">Registered Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $totalSarees ?></div>
                <div class="stat-label">Total Sarees</div>
            </div>
        </div>

        <!-- Charts -->
        <div class="chart-grid">
            <!-- Monthly Revenue Chart -->
            <div class="chart-card full-width">
                <div class="chart-title">Monthly Revenue (<?= $currentYear ?>)</div>
                <canvas id="revenueChart"></canvas>
            </div>

            <!-- Popular Sarees -->
            <div class="chart-card">
                <div class="chart-title">Most Popular Sarees</div>
                <canvas id="popularChart"></canvas>
            </div>

            <!-- Occasion Breakdown -->
            <div class="chart-card">
                <div class="chart-title">Bookings by Occasion</div>
                <canvas id="occasionChart"></canvas>
            </div>
        </div>
    </main>
</div>

<script>
// Monthly Revenue Chart
const ctx1 = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx1, {
    type: 'bar',
    data: {
        labels: <?= json_encode($monthNames) ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?= json_encode($revenueData) ?>,
            backgroundColor: '#6B1F2A',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top' }
        },
        scales: {
            y: {
                ticks: {
                    callback: function(val) {
                        return '₹' + val.toLocaleString();
                    }
                }
            }
        }
    }
});

<?php if (!empty($popular)): ?>
// Popular Sarees Chart
const ctx2 = document.getElementById('popularChart').getContext('2d');
new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($popular, 'name')) ?>,
        datasets: [{
            label: 'Number of Rentals',
            data: <?= json_encode(array_column($popular, 'count')) ?>,
            backgroundColor: '#C9A84C',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        indexAxis: 'y',
        plugins: {
            legend: { position: 'top' }
        }
    }
});
<?php endif; ?>

<?php if (!empty($occasionData)): ?>
// Occasion Chart
const ctx3 = document.getElementById('occasionChart').getContext('2d');
new Chart(ctx3, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_column($occasionData, 'occasion')) ?>,
        datasets: [{
            data: <?= json_encode(array_column($occasionData, 'count')) ?>,
            backgroundColor: ['#6B1F2A', '#C9A84C', '#8B2F3F', '#4A3728', '#E2C97E', '#7A5C4A']
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
<?php endif; ?>
</script>

</body>
</html>