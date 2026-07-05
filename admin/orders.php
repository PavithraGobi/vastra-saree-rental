<?php
require_once '../config/db.php';
require_once '../config/app.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();
$admin_active = 'orders';

// Update order status
if (isset($_POST['update_status'])) {
    csrfVerify();

    $order_id = (int)$_POST['order_id'];
    $status   = $_POST['status'] ?? '';

    require_once '../includes/validation.php';
    if (!in_array($status, ALLOWED_RENTAL_STATUSES, true)) {
        header('Location: orders.php?error=invalid_status');
        exit;
    }

    // 'rentals' is a read-only view; writes go to the real 'bookings' table.
    $exists = $pdo->prepare("SELECT id FROM rentals WHERE id = ?");
    $exists->execute([$order_id]);
    if (!$exists->fetch()) {
        header('Location: orders.php?error=not_found');
        exit;
    }

    $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);

    // Notify the customer when their order reaches a status they'd actually
    // want to know about. Best-effort — never block the admin action.
    if (in_array($status, ['completed', 'cancelled', 'active'], true)) {
        try {
            $infoStmt = $pdo->prepare("
                SELECT r.id, u.name, u.email, s.name AS saree_name
                FROM rentals r
                JOIN users u ON r.user_id = u.id
                JOIN sarees s ON r.saree_id = s.id
                WHERE r.id = ?
            ");
            $infoStmt->execute([$order_id]);
            $orderInfo = $infoStmt->fetch();

            if ($orderInfo && !empty($orderInfo['email'])) {
                $orderNoDisplay = 'VTR-' . str_pad((string)$orderInfo['id'], 5, '0', STR_PAD_LEFT);
                $statusMessages = [
                    'active'    => 'is now active — enjoy your saree!',
                    'completed' => 'has been marked completed. Thank you for renting with us!',
                    'cancelled' => 'has been cancelled. If this is unexpected, please contact support.',
                ];
                $emailBody = "Hi {$orderInfo['name']},\n\n"
                    . "Your order {$orderNoDisplay} ({$orderInfo['saree_name']}) {$statusMessages[$status]}\n\n"
                    . "You can view full details anytime from 'My Orders' on the site.\n\n"
                    . "Need help? Contact us at " . SUPPORT_EMAIL . " or " . SUPPORT_PHONE_DISPLAY . ".";

                sendSecureMail($orderInfo['email'], "Order {$orderNoDisplay} - " . ucfirst($status), $emailBody);
            }
        } catch (\Throwable $mailErr) {
            error_log('admin/orders.php: status-change email failed — ' . $mailErr->getMessage());
        }
    }

    header('Location: orders.php?updated=1');
    exit;
}

$status_filter = $_GET['status'] ?? 'all';
$allowedFilters = ['all', 'pending', 'confirmed', 'active', 'return_requested', 'completed', 'cancelled', 'approved'];
if (!in_array($status_filter, $allowedFilters, true)) {
    $status_filter = 'all';
}

$search = trim($_GET['search'] ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset  = ($page - 1) * $perPage;

$where  = '';
$params = [];

if ($status_filter !== 'all') {
    $where = 'WHERE r.status = ?';
    $params[] = $status_filter;
}

if (!empty($search)) {
    $searchParam = '%' . $search . '%';
    if ($where) {
        $where .= ' AND (r.id LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR s.name LIKE ?)';
    } else {
        $where = 'WHERE (r.id LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR s.name LIKE ?)';
    }
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
    $params[] = $searchParam;
}

$countSql = "SELECT COUNT(*) FROM rentals r JOIN users u ON r.user_id = u.id JOIN sarees s ON r.saree_id = s.id {$where}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalOrders  = (int)$countStmt->fetchColumn();
$totalPages   = max(1, (int)ceil($totalOrders / $perPage));

$sql = "
    SELECT r.*,
           u.name as user_name,
           u.email,
           s.name as saree_name,
           s.image,
           DATEDIFF(r.rental_to, r.rental_from) as rental_days
    FROM rentals r
    JOIN users u ON r.user_id = u.id
    JOIN sarees s ON r.saree_id = s.id
    {$where}
    ORDER BY r.created_at DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$statusCounts = $pdo->query("
    SELECT status, COUNT(*) AS cnt FROM rentals GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

$pending         = (int)($statusCounts['pending'] ?? 0);
$approved        = (int)($statusCounts['approved'] ?? 0);
$confirmed       = (int)($statusCounts['confirmed'] ?? 0);
$active          = (int)($statusCounts['active'] ?? 0);
$completed       = (int)($statusCounts['completed'] ?? 0);
$cancelled       = (int)($statusCounts['cancelled'] ?? 0);
$returnRequested = (int)($statusCounts['return_requested'] ?? 0);
$allCount        = array_sum($statusCounts);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Orders — VASTRA™ Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #F5F0EA;
            font-family: 'DM Sans', sans-serif;
        }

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

        /* ── MAIN CONTENT ── */
        .admin-content {
            padding: 28px 32px;
            background: #F5F0EA;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 1px solid #E8DDD2;
        }
        .page-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            color: #2C1810;
        }
        .page-header h1 small {
            font-size: 14px;
            font-weight: 400;
            color: #8A7A6A;
            font-family: 'DM Sans', sans-serif;
        }
        .page-header .count {
            font-size: 13px;
            color: #8A7A6A;
            background: #FDFBF9;
            padding: 6px 16px;
            border-radius: 30px;
            border: 1px solid #E8DDD2;
        }

        /* ── ALERT ── */
        .alert {
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            border: 1px solid transparent;
        }
        .alert-success {
            background: #E8F5E9;
            border-color: #C6F6D5;
            color: #166534;
        }

        /* ── FILTERS ── */
        .filter-bar {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .filter-btn {
            padding: 8px 18px;
            border-radius: 30px;
            text-decoration: none;
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            color: #4A3728;
            font-size: 12px;
            font-weight: 500;
            transition: all 0.2s;
            font-family: 'DM Sans', sans-serif;
        }
        .filter-btn:hover {
            border-color: #C9A84C;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(44,24,16,0.06);
        }
        .filter-btn.active {
            background: #6B1F2A;
            color: #F5F0EA;
            border-color: #6B1F2A;
        }

        /* ── SEARCH BAR ── */
        .search-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .search-form {
            display: flex;
            gap: 8px;
            flex: 1;
            min-width: 200px;
        }
        .search-input {
            flex: 1;
            padding: 10px 16px;
            border: 1px solid #E8DDD2;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            background: #FDFBF9;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            min-width: 150px;
        }
        .search-input:focus {
            border-color: #C9A84C;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.1);
        }
        .search-input::placeholder {
            color: #B8A99A;
        }
        .search-btn {
            padding: 10px 24px;
            background: #6B1F2A;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
            white-space: nowrap;
        }
        .search-btn:hover {
            background: #4A1520;
            transform: translateY(-1px);
        }
        .search-btn:active {
            transform: translateY(0);
        }
        .search-clear {
            padding: 10px 16px;
            background: #F5F0EA;
            color: #8A7A6A;
            border: 1px solid #E8DDD2;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.2s;
            display: flex;
            align-items: center;
        }
        .search-clear:hover {
            background: #EDE5DB;
            border-color: #D5C8B8;
            color: #6A5A4A;
        }

        /* ── TABLE ── */
        .table-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(44,24,16,0.04);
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
            border-bottom: 2px solid #E8DDD2;
        }
        .admin-table td {
            padding: 12px 18px;
            border-bottom: 1px solid #F0ECE6;
            color: #2C1810;
            vertical-align: middle;
        }
        .admin-table tr:last-child td {
            border-bottom: none;
        }
        .admin-table tr:hover td {
            background: #FAF6F0;
        }

        /* ── ORDER IMAGE ── */
        .order-image {
            width: 40px;
            height: 48px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #EDE5DB;
        }

        /* ── STATUS BADGE ── */
        .status-badge {
            display: inline-block;
            padding: 3px 14px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.3px;
        }
        .status-badge.pending { background: #FFFBEB; color: #B45309; }
        .status-badge.approved { background: #E8F5E9; color: #166534; }
        .status-badge.confirmed { background: #E3F0FF; color: #1D4ED8; }
        .status-badge.active { background: #E8F5E9; color: #166534; }
        .status-badge.return_requested { background: #FFF7ED; color: #C2410C; }
        .status-badge.completed { background: #E8F5E9; color: #166534; }
        .status-badge.cancelled { background: #FDE8E8; color: #DC2626; }

        /* ─── ACTION DROPDOWN ─── */
        .action-group {
            display: flex;
            gap: 6px;
            align-items: center;
            flex-wrap: wrap;
        }

        .action-dropdown {
            position: relative;
            display: inline-block;
        }

        .action-dropdown-trigger {
            padding: 6px 16px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            background: #FAF6F0;
            color: #4A3728;
            border: 1px solid #E8DDD2;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
            letter-spacing: 0.3px;
        }
        .action-dropdown-trigger:hover {
            border-color: #C9A84C;
            color: #2C1810;
            background: #F5F0EA;
        }
        .action-dropdown-trigger .arrow {
            transition: transform 0.3s ease;
            font-size: 8px;
            margin-left: 2px;
            color: #B8A99A;
        }
        .action-dropdown.open .action-dropdown-trigger .arrow {
            transform: rotate(180deg);
        }
        .action-dropdown.open .action-dropdown-trigger {
            border-color: #C9A84C;
            background: #F5F0EA;
        }

        .action-dropdown-menu {
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            min-width: 180px;
            background: #FFFFFF;
            border: 1px solid #E8DDD2;
            border-radius: 8px;
            box-shadow: 0 12px 40px rgba(44,24,16,0.12);
            padding: 4px 0;
            z-index: 100;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px) scale(0.98);
            transition: all 0.2s ease;
            transform-origin: top right;
        }
        .action-dropdown.open .action-dropdown-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
        }

        .action-dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 16px;
            font-size: 12px;
            font-weight: 500;
            font-family: 'DM Sans', sans-serif;
            color: #4A3728;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.15s ease;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
        }
        .action-dropdown-item:hover {
            background: #FAF6F0;
            color: #2C1810;
        }
        .action-dropdown-item .icon {
            font-size: 14px;
            opacity: 0.6;
            width: 20px;
            text-align: center;
        }
        .action-dropdown-item:hover .icon {
            opacity: 1;
        }
        .action-dropdown-item:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .action-dropdown-item:disabled:hover {
            background: none;
        }

        .action-dropdown-divider {
            height: 1px;
            background: #F0ECE6;
            margin: 4px 12px;
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #8A7A6A;
        }
        .empty-state .icon {
            font-size: 48px;
            display: block;
            margin-bottom: 12px;
            opacity: 0.6;
        }
        .empty-state p {
            font-size: 15px;
            font-weight: 500;
        }
        .empty-state .sub {
            font-size: 13px;
            color: #B8A99A;
            margin-top: 4px;
        }

        /* ── PAGINATION ── */
        .pagination {
            display: flex;
            gap: 6px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .pagination a {
            padding: 6px 14px;
            border: 1px solid #E8DDD2;
            border-radius: 4px;
            text-decoration: none;
            font-size: 13px;
            color: #4A3728;
            transition: all 0.15s;
            background: #FDFBF9;
        }
        .pagination a:hover {
            border-color: #C9A84C;
            background: #FAF6F0;
        }
        .pagination a.active {
            background: #6B1F2A;
            color: #fff;
            border-color: #6B1F2A;
        }

        /* ── RESPONSIVE ── */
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
            .admin-content {
                padding: 16px;
            }
            .page-header h1 {
                font-size: 20px;
            }
            .admin-table {
                font-size: 12px;
            }
            .admin-table th,
            .admin-table td {
                padding: 10px 12px;
            }
            .order-image {
                width: 32px;
                height: 40px;
            }
            .filter-btn {
                font-size: 11px;
                padding: 6px 14px;
            }
            .action-dropdown-trigger {
                padding: 5px 12px;
                font-size: 10px;
            }
            .action-dropdown-menu {
                min-width: 160px;
                right: -8px;
            }
            .page-header {
                flex-wrap: wrap;
                gap: 8px;
            }
            .search-bar {
                flex-direction: column;
            }
            .search-form {
                min-width: 100%;
            }
        }

        @media (max-width: 480px) {
            .admin-content {
                padding: 12px;
            }
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            .page-header h1 {
                font-size: 18px;
            }
            .admin-table {
                font-size: 11px;
            }
            .admin-table th,
            .admin-table td {
                padding: 8px 10px;
            }
            .filter-bar {
                gap: 4px;
            }
            .filter-btn {
                font-size: 10px;
                padding: 4px 10px;
            }
            .action-group {
                flex-direction: column;
                gap: 6px;
                width: 100%;
            }
            .action-dropdown {
                width: 100%;
            }
            .action-dropdown-trigger {
                width: 100%;
                justify-content: center;
                padding: 8px 16px;
            }
            .action-dropdown-menu {
                right: 0;
                left: 0;
                min-width: unset;
            }
            .search-input {
                font-size: 12px;
                padding: 8px 12px;
            }
            .search-btn {
                padding: 8px 16px;
                font-size: 11px;
            }
            .search-clear {
                padding: 8px 12px;
                font-size: 11px;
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
        <div class="page-header">
            <h1>Orders <small>· Manage rentals</small></h1>
            <span class="count"><?= $totalOrders ?> orders</span>
        </div>

        <!-- ─── ALERT ─── -->
        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">✓ Order status updated successfully.</div>
        <?php endif; ?>

        <!-- ─── FILTERS ─── -->
        <div class="filter-bar">
            <a href="?status=all<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="filter-btn <?= $status_filter === 'all' ? 'active' : '' ?>">All (<?= $allCount ?>)</a>
            <a href="?status=pending<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="filter-btn <?= $status_filter === 'pending' ? 'active' : '' ?>">Pending (<?= $pending ?>)</a>
            <a href="?status=confirmed<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="filter-btn <?= $status_filter === 'confirmed' ? 'active' : '' ?>">Confirmed (<?= $confirmed ?>)</a>
            <a href="?status=active<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="filter-btn <?= $status_filter === 'active' ? 'active' : '' ?>">Active (<?= $active ?>)</a>
            <a href="?status=return_requested<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="filter-btn <?= $status_filter === 'return_requested' ? 'active' : '' ?>">Return (<?= $returnRequested ?>)</a>
            <a href="?status=completed<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="filter-btn <?= $status_filter === 'completed' ? 'active' : '' ?>">Completed (<?= $completed ?>)</a>
            <a href="?status=cancelled<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="filter-btn <?= $status_filter === 'cancelled' ? 'active' : '' ?>">Cancelled (<?= $cancelled ?>)</a>
        </div>

        <!-- ─── SEARCH BAR ─── -->
        <div class="search-bar">
            <form method="GET" class="search-form">
                <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
                <input type="text" 
                       name="search" 
                       class="search-input"
                       placeholder="🔍 Search by order #, customer, or saree..." 
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="search-btn">Search</button>
                <?php if (!empty($search)): ?>
                    <a href="?status=<?= htmlspecialchars($status_filter) ?>" class="search-clear">✕ Clear</a>
                <?php endif; ?>
            </form>
        </div>

        <!-- ─── TABLE ─── -->
        <div class="table-card">
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Date</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <span class="icon">📦</span>
                                        <p><?= !empty($search) ? 'No orders found matching "' . htmlspecialchars($search) . '"' : 'No orders found' ?></p>
                                        <div class="sub">Try adjusting your search or filter criteria</div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600; font-size:13px; color:#2C1810;">#VST<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></div>
                                        <div style="font-size:11px; color:#8A7A6A;"><?= htmlspecialchars($order['saree_name']) ?></div>
                                    </td>
                                    <td style="font-size:12px; color:#8A7A6A;">
                                        <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?>
                                    </td>
                                    <td>
                                        <div style="font-weight:500; font-size:13px; color:#2C1810;"><?= htmlspecialchars($order['user_name']) ?></div>
                                        <div style="font-size:11px; color:#8A7A6A;"><?= htmlspecialchars($order['email']) ?></div>
                                    </td>
                                    <td style="font-weight:600; color:#6B1F2A; font-size:14px;">
                                        ₹<?= number_format($order['total_amount']) ?>
                                    </td>
                                    <td style="font-size:12px; color:#6A5A4A;">1 item</td>
                                    <td>
                                        <span class="status-badge <?= $order['status'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $order['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-group">

                                            <!-- ─── ACTION DROPDOWN ─── -->
                                            <div class="action-dropdown" id="dropdown-<?= $order['id'] ?>">
                                                <button class="action-dropdown-trigger" onclick="toggleDropdown(<?= $order['id'] ?>)">
                                                    Update Status
                                                    <span class="arrow">▼</span>
                                                </button>
                                                <div class="action-dropdown-menu">
                                                    <?php 
                                                    $statusOptions = [
                                                        'pending' => 'Pending',
                                                        'confirmed' => 'Confirmed',
                                                        'active' => 'Active',
                                                        'return_requested' => 'Return Requested',
                                                        'completed' => 'Completed',
                                                        'cancelled' => 'Cancelled'
                                                    ];
                                                    foreach ($statusOptions as $val => $label):
                                                        $isCurrent = $order['status'] === $val;
                                                    ?>
                                                        <form method="POST" style="display:contents;">
                                                            <?php csrfField(); ?>
                                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                                            <input type="hidden" name="status" value="<?= $val ?>">
                                                            <button type="submit" name="update_status" class="action-dropdown-item" <?= $isCurrent ? 'disabled' : '' ?>>
                                                                <span class="icon"><?= $isCurrent ? '✓' : '○' ?></span>
                                                                <?= $label ?>
                                                                <?php if ($isCurrent): ?>
                                                                    <span style="margin-left:auto;font-size:10px;color:#8A7A6A;">(current)</span>
                                                                <?php endif; ?>
                                                            </button>
                                                        </form>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ─── PAGINATION ─── -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?status=<?= urlencode($status_filter) ?>&page=<?= $p ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="<?= $p === $page ? 'active' : '' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </main>
</div>

<script>
// ─── TOGGLE DROPDOWN ───
function toggleDropdown(orderId) {
    const dropdown = document.getElementById('dropdown-' + orderId);
    if (!dropdown) return;
    
    // Close all other dropdowns
    document.querySelectorAll('.action-dropdown.open').forEach(d => {
        if (d.id !== 'dropdown-' + orderId) {
            d.classList.remove('open');
        }
    });
    
    dropdown.classList.toggle('open');
}

// ─── CLOSE DROPDOWN ON CLICK OUTSIDE ───
document.addEventListener('click', function(e) {
    if (!e.target.closest('.action-dropdown')) {
        document.querySelectorAll('.action-dropdown.open').forEach(d => {
            d.classList.remove('open');
        });
    }
});

// ─── CLOSE DROPDOWN ON ESCAPE ───
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.action-dropdown.open').forEach(d => {
            d.classList.remove('open');
        });
    }
});
</script>

</body>
</html>