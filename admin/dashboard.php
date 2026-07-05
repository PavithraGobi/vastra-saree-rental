<?php
require_once '../config/db.php';
require_once '../config/app.php';
require_once '../includes/auth.php';
requireAdmin();
$admin_active = 'dashboard';

// Get stats (single query)
$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM sarees) AS total_sarees,
        (SELECT COUNT(*) FROM users WHERE role = 'user') AS total_users,
        (SELECT COUNT(*) FROM rentals) AS total_rentals,
        (SELECT COALESCE(SUM(total_amount), 0) FROM rentals) AS total_revenue
")->fetch();

$totalSarees   = (int)$stats['total_sarees'];
$totalUsers    = (int)$stats['total_users'];
$totalRentals  = (int)$stats['total_rentals'];
$totalRevenue  = (float)$stats['total_revenue'];

// Current month stats
$currentMonth = date('m');
$currentYear  = date('Y');
$monthlyStmt  = $pdo->prepare("
    SELECT
        COALESCE(SUM(total_amount), 0) AS revenue,
        COUNT(*) AS bookings
    FROM rentals
    WHERE created_at >= ? AND created_at < ?
");
$monthStart = "{$currentYear}-{$currentMonth}-01 00:00:00";
$monthEnd   = date('Y-m-d', strtotime("{$currentYear}-{$currentMonth}-01 +1 month")) . ' 00:00:00';
$monthlyStmt->execute([$monthStart, $monthEnd]);
$monthlyRow      = $monthlyStmt->fetch();
$monthlyRevenue  = (float)$monthlyRow['revenue'];
$monthlyBookings = (int)$monthlyRow['bookings'];

// Last month stats (for % change comparisons)
$lastMonthStart = date('Y-m-d', strtotime("{$currentYear}-{$currentMonth}-01 -1 month")) . ' 00:00:00';
$lastMonthEnd   = $monthStart;
$monthlyStmt->execute([$lastMonthStart, $lastMonthEnd]);
$lastMonthRow      = $monthlyStmt->fetch();
$lastMonthRevenue  = (float)$lastMonthRow['revenue'];
$lastMonthBookings = (int)$lastMonthRow['bookings'];

// % change helpers (null when there's no baseline to compare against)
function pctChange($current, $previous) {
    if ($previous <= 0) return null;
    return (($current - $previous) / $previous) * 100;
}
$revenueChangePct  = pctChange($monthlyRevenue, $lastMonthRevenue);
$bookingsChangePct = pctChange($monthlyBookings, $lastMonthBookings);

// Status breakdown (single query)
$statusRow = $pdo->query("
    SELECT
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending,
        SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) AS approved,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
    FROM rentals
")->fetch();

$pending   = (int)($statusRow['pending'] ?? 0);
$approved  = (int)($statusRow['approved'] ?? 0);
$completed = (int)($statusRow['completed'] ?? 0);
$cancelled = (int)($statusRow['cancelled'] ?? 0);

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

// Monthly data for chart (last 6 months)
$rawMonthly = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COALESCE(SUM(total_amount),0) AS revenue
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
    <title>Dashboard — VASTRA™ Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* ── WARM ADMIN THEME ── */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #F5F0EA;
            font-family: 'DM Sans', sans-serif;
        }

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

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 1px solid #E8DDD2;
        }
        .admin-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            color: #2C1810;
        }
        .admin-header h1 small {
            font-size: 14px;
            font-weight: 400;
            color: #8A7A6A;
            font-family: 'DM Sans', sans-serif;
        }
        .admin-header .date {
            font-size: 13px;
            color: #8A7A6A;
            background: #FDFBF9;
            padding: 6px 16px;
            border-radius: 30px;
            border: 1px solid #E8DDD2;
        }

        /* ─── STATS GRID ─── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 28px;
        }
        .stat-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 18px 22px;
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
            display: block;
            text-decoration: none;
            cursor: pointer;
        }
        .stat-card::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #6B1F2A, #C9A84C);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        .stat-card:hover::after {
            opacity: 1;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(44,24,16,0.06);
            border-color: #C9A84C;
        }
        .stat-card .number {
            font-family: 'Playfair Display', serif;
            font-size: 30px;
            font-weight: 700;
            color: #6B1F2A;
        }
        .stat-card .number .currency {
            font-size: 18px;
            color: #C9A84C;
        }
        .stat-card .label {
            font-size: 12px;
            color: #8A7A6A;
            margin-top: 2px;
            font-weight: 500;
            letter-spacing: 0.5px;
        }
        .stat-card .icon-bg {
            position: absolute;
            right: 12px;
            bottom: 12px;
            font-size: 36px;
            opacity: 0.06;
            color: #6B1F2A;
        }
        .stat-card .delta {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 11px;
            font-weight: 600;
            margin-top: 6px;
            padding: 2px 8px;
            border-radius: 20px;
        }
        .stat-card .delta.up {
            color: #166534;
            background: #E8F5E9;
        }
        .stat-card .delta.down {
            color: #DC2626;
            background: #FDE8E8;
        }
        .stat-card .delta .sub {
            color: #B8A8A0;
            font-weight: 400;
            margin-left: 2px;
        }

        /* ─── ANALYTICS ROW ─── */
        .analytics-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 24px;
        }
        .analytics-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 18px 22px;
            transition: all 0.2s ease;
        }
        .analytics-card:hover {
            box-shadow: 0 4px 16px rgba(44,24,16,0.04);
        }
        .analytics-card .title {
            font-size: 13px;
            font-weight: 600;
            color: #2C1810;
            margin-bottom: 14px;
            padding-bottom: 10px;
            border-bottom: 2px solid #C9A84C;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .analytics-card .title .title-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .analytics-card .title .icon-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: rgba(201,168,76,0.12);
            font-size: 14px;
            flex-shrink: 0;
        }
        .analytics-card .title a {
            font-size: 12px;
            color: #6B1F2A;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .analytics-card .title a:hover {
            color: #C9A84C;
        }

        /* ─── MONTHLY STATS ─── */
        .monthly-stats {
            display: flex;
            justify-content: space-around;
            text-align: center;
        }
        .monthly-stats .value {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: #6B1F2A;
        }
        .monthly-stats .label {
            font-size: 12px;
            color: #8A7A6A;
            margin-top: 2px;
        }

        /* ─── STATUS GRID ─── */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
        }
        .status-item {
            text-align: center;
            padding: 12px 8px;
            border-radius: 8px;
            font-size: 13px;
            transition: all 0.2s ease;
        }
        .status-item:hover {
            transform: scale(1.02);
        }
        .status-item .number {
            font-size: 24px;
            font-weight: 700;
        }
        .status-item .label {
            font-size: 11px;
            font-weight: 500;
            margin-top: 2px;
            opacity: 0.8;
        }
        .status-pending { background: #FFF8E7; color: #B45309; }
        .status-approved { background: #E8F5E9; color: #166534; }
        .status-completed { background: #E3F0FF; color: #1D4ED8; }
        .status-cancelled { background: #FDE8E8; color: #DC2626; }

        /* ─── POPULAR LIST ─── */
        .popular-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .popular-list li {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #F0ECE6;
            font-size: 13px;
        }
        .popular-list li:last-child {
            border-bottom: none;
        }
        .popular-list .name {
            color: #4A3A2A;
        }
        .popular-list .count {
            color: #6B1F2A;
            font-weight: 600;
            background: #F5F0EA;
            padding: 0 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        /* ─── CHART ─── */
        .chart-container {
            margin-top: 4px;
            height: 160px;
        }
        .chart-container canvas {
            width: 100% !important;
            height: 100% !important;
        }

        /* ─── RECENT ORDERS TABLE ─── */
        .table-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            overflow: hidden;
        }
        .table-card .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 22px;
            border-bottom: 1px solid #E8DDD2;
            background: #FAF6F0;
        }
        .table-card .table-header h3 {
            font-size: 15px;
            font-weight: 600;
            color: #2C1810;
        }
        .table-card .table-header a {
            font-size: 12px;
            color: #6B1F2A;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .table-card .table-header a:hover {
            color: #C9A84C;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .admin-table th {
            text-align: left;
            padding: 12px 18px;
            background: #FAF6F0;
            font-weight: 600;
            color: #5A4A3A;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .admin-table td {
            padding: 12px 18px;
            border-bottom: 1px solid #F0ECE6;
            color: #2C1810;
        }
        .admin-table tr:last-child td {
            border-bottom: none;
        }
        .admin-table tr:hover td {
            background: #FAF6F0;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-badge.pending { background: #FFF8E7; color: #B45309; }
        .status-badge.approved { background: #E8F5E9; color: #166534; }
        .status-badge.completed { background: #E3F0FF; color: #1D4ED8; }
        .status-badge.cancelled { background: #FDE8E8; color: #DC2626; }

        /* ─── EMPTY STATE ─── */
        .empty-state {
            text-align: center;
            padding: 32px 20px;
            color: #8A7A6A;
        }
        .empty-state .icon {
            font-size: 32px;
            display: block;
            margin-bottom: 6px;
        }

        /* ─── RESPONSIVE ─── */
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
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .analytics-row {
                grid-template-columns: 1fr;
            }
            .status-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .admin-content {
                padding: 16px;
            }
            .admin-header h1 {
                font-size: 20px;
            }
            .stat-card .number {
                font-size: 24px;
            }
            .admin-table {
                font-size: 12px;
            }
            .admin-table th,
            .admin-table td {
                padding: 10px 14px;
            }
            .table-card .table-header {
                padding: 12px 16px;
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            .stat-card {
                padding: 14px 16px;
            }
            .stat-card .number {
                font-size: 20px;
            }
            .monthly-stats .value {
                font-size: 22px;
            }
            .admin-content {
                padding: 12px;
            }
            .admin-header h1 {
                font-size: 18px;
            }
            .admin-table {
                font-size: 11px;
            }
            .admin-table th,
            .admin-table td {
                padding: 8px 10px;
            }
            .status-item .number {
                font-size: 18px;
            }
            .status-grid {
                grid-template-columns: 1fr 1fr;
                gap: 6px;
            }
            .status-item {
                padding: 8px 4px;
            }
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-wrap">

    <!-- ─── SIDEBAR ─── -->
    <?php include_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- ─── MAIN CONTENT ─── -->
    <main class="admin-content">

        <!-- ─── HEADER ─── -->
        <div class="admin-header">
            <h1>Dashboard <small>· Welcome back</small></h1>
            <span class="date"><?= date('l, d M Y') ?></span>
        </div>

        <!-- ─── STATS ─── -->
        <div class="stats-grid">
            <a href="<?= url("admin/orders.php") ?>" class="stat-card">
                <div class="number"><span class="currency">₹</span><?= number_format($totalRevenue) ?></div>
                <div class="label">Total Revenue</div>
                <?php if ($revenueChangePct !== null): ?>
                    <span class="delta <?= $revenueChangePct >= 0 ? 'up' : 'down' ?>">
                        <?= $revenueChangePct >= 0 ? '▲' : '▼' ?> <?= number_format(abs($revenueChangePct), 1) ?>%
                        <span class="sub">vs last month</span>
                    </span>
                <?php endif; ?>
                <div class="icon-bg">💰</div>
            </a>
            <a href="<?= url("admin/orders.php") ?>" class="stat-card">
                <div class="number"><?= $totalRentals ?></div>
                <div class="label">Total Orders</div>
                <?php if ($bookingsChangePct !== null): ?>
                    <span class="delta <?= $bookingsChangePct >= 0 ? 'up' : 'down' ?>">
                        <?= $bookingsChangePct >= 0 ? '▲' : '▼' ?> <?= number_format(abs($bookingsChangePct), 1) ?>%
                        <span class="sub">vs last month</span>
                    </span>
                <?php endif; ?>
                <div class="icon-bg">📦</div>
            </a>
            <a href="<?= url("admin/manage-products.php") ?>" class="stat-card">
                <div class="number"><?= $totalSarees ?></div>
                <div class="label">Products</div>
                <div class="icon-bg">👗</div>
            </a>
            <a href="<?= url("admin/users.php") ?>" class="stat-card">
                <div class="number"><?= $totalUsers ?></div>
                <div class="label">Users</div>
                <div class="icon-bg">👤</div>
            </a>
        </div>

        <!-- ─── ANALYTICS ROW 1 ─── -->
        <div class="analytics-row">

            <!-- This Month -->
            <div class="analytics-card">
                <div class="title">
                    <span class="title-left"><span class="icon-badge">📅</span> This Month</span>
                </div>
                <div class="monthly-stats">
                    <div>
                        <div class="value"><span style="font-size:16px;color:#C9A84C;">₹</span><?= number_format($monthlyRevenue) ?></div>
                        <div class="label">Revenue</div>
                    </div>
                    <div>
                        <div class="value"><?= $monthlyBookings ?></div>
                        <div class="label">Bookings</div>
                    </div>
                </div>
            </div>

            <!-- Popular Products -->
            <div class="analytics-card">
                <div class="title">
                    <span class="title-left"><span class="icon-badge">⭐</span> Most Popular</span>
                </div>
                <?php if (empty($popularSarees)): ?>
                    <div class="empty-state">
                        <span class="icon">📊</span>
                        <p>No data yet</p>
                    </div>
                <?php else: ?>
                    <ul class="popular-list">
                        <?php foreach ($popularSarees as $s): ?>
                            <li>
                                <span class="name"><?= htmlspecialchars($s['name']) ?></span>
                                <span class="count"><?= $s['count'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- ─── ANALYTICS ROW 2 ─── -->
        <div class="analytics-row">

            <!-- Booking Status -->
            <div class="analytics-card">
                <div class="title">
                    <span class="title-left"><span class="icon-badge">📊</span> Order Status</span>
                </div>
                <div class="status-grid">
                    <div class="status-item status-pending">
                        <div class="number"><?= $pending ?></div>
                        <div class="label">Pending</div>
                    </div>
                    <div class="status-item status-approved">
                        <div class="number"><?= $approved ?></div>
                        <div class="label">Approved</div>
                    </div>
                    <div class="status-item status-completed">
                        <div class="number"><?= $completed ?></div>
                        <div class="label">Completed</div>
                    </div>
                    <div class="status-item status-cancelled">
                        <div class="number"><?= $cancelled ?></div>
                        <div class="label">Cancelled</div>
                    </div>
                </div>
            </div>

            <!-- Revenue Chart -->
            <div class="analytics-card">
                <div class="title">
                    <span class="title-left"><span class="icon-badge">📈</span> Revenue Trend</span>
                </div>
                <div class="chart-container">
                    <canvas id="revenueChart"></canvas>
                </div>
            </div>
        </div>

        <!-- ─── RECENT ORDERS ─── -->
        <div class="table-card">
            <div class="table-header">
                <h3>Recent Orders</h3>
                <a href="<?= url("admin/orders.php") ?>">View All →</a>
            </div>

            <?php if (empty($recentRentals)): ?>
                <div class="empty-state" style="padding:32px;">
                    <span class="icon">📦</span>
                    <p>No orders yet</p>
                </div>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentRentals as $r): ?>
                                <tr>
                                    <td><strong style="color:#6B1F2A;">#VST<?= str_pad($r['id'], 5, '0', STR_PAD_LEFT) ?></strong></td>
                                    <td><?= htmlspecialchars($r['user_name']) ?></td>
                                    <td><strong>₹<?= number_format($r['total_amount']) ?></strong></td>
                                    <td>
                                        <span class="status-badge <?= $r['status'] ?>">
                                            <?= ucfirst($r['status']) ?>
                                        </span>
                                    </td>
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
// ─── REVENUE CHART ───
const ctx = document.getElementById('revenueChart').getContext('2d');
new Chart(ctx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($monthlyData, 'month')) ?>,
        datasets: [{
            label: 'Revenue (₹)',
            data: <?= json_encode(array_column($monthlyData, 'revenue')) ?>,
            backgroundColor: 'rgba(107,31,42,0.08)',
            borderColor: '#6B1F2A',
            borderWidth: 2.5,
            pointBackgroundColor: '#C9A84C',
            pointBorderColor: '#6B1F2A',
            pointBorderWidth: 2,
            pointRadius: 4,
            pointHoverRadius: 7,
            tension: 0.3,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#2C1810',
                titleColor: '#F5F0EA',
                bodyColor: '#C9A84C',
                borderColor: '#C9A84C',
                borderWidth: 1,
                padding: 10,
                callbacks: {
                    label: function(context) {
                        return '₹' + context.raw.toLocaleString('en-IN');
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString('en-IN');
                    },
                    color: '#8A7A6A'
                },
                grid: {
                    color: 'rgba(44,24,16,0.06)'
                }
            },
            x: {
                ticks: {
                    color: '#8A7A6A'
                },
                grid: {
                    display: false
                }
            }
        }
    }
});
</script>

</body>
</html>