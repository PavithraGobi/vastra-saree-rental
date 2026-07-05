<?php
require_once '../config/db.php';
require_once '../config/app.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
require_once '../includes/validation.php';
requireAdmin();
$admin_active = 'coupons';

// Fix existing table structure
try {
    $columns = $pdo->query("SHOW COLUMNS FROM coupons")->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('discount_type', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN discount_type ENUM('percentage', 'fixed') DEFAULT 'percentage'");
    }
    if (!in_array('discount_value', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN discount_value DECIMAL(10,2) DEFAULT 0");
    }
    if (!in_array('min_order_amount', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN min_order_amount DECIMAL(10,2) DEFAULT 0");
    }
    if (!in_array('max_discount', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN max_discount DECIMAL(10,2) DEFAULT NULL");
    }
    if (!in_array('usage_limit', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN usage_limit INT DEFAULT NULL");
    }
    if (!in_array('used_count', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN used_count INT DEFAULT 0");
    }
    if (!in_array('valid_from', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN valid_from DATE DEFAULT NULL");
    }
    if (!in_array('valid_to', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN valid_to DATE DEFAULT NULL");
    }
    if (!in_array('is_active', $columns)) {
        $pdo->exec("ALTER TABLE coupons ADD COLUMN is_active TINYINT(1) DEFAULT 1");
    }
    
    $pdo->exec("UPDATE coupons SET discount_type = 'percentage' WHERE discount_type IS NULL");
    $pdo->exec("UPDATE coupons SET discount_value = 10 WHERE discount_value IS NULL OR discount_value = 0");
    $pdo->exec("UPDATE coupons SET valid_from = CURDATE() WHERE valid_from IS NULL");
    $pdo->exec("UPDATE coupons SET valid_to = DATE_ADD(CURDATE(), INTERVAL 30 DAY) WHERE valid_to IS NULL");
    $pdo->exec("UPDATE coupons SET is_active = 1 WHERE is_active IS NULL");
    
} catch (PDOException $e) {
    // Table might not exist yet
}

$pdo->exec("
    CREATE TABLE IF NOT EXISTS coupons (
        id INT AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(50) UNIQUE NOT NULL,
        discount_type ENUM('percentage', 'fixed') DEFAULT 'percentage',
        discount_value DECIMAL(10,2) NOT NULL DEFAULT 10,
        min_order_amount DECIMAL(10,2) DEFAULT 0,
        max_discount DECIMAL(10,2) DEFAULT NULL,
        usage_limit INT DEFAULT NULL,
        used_count INT DEFAULT 0,
        valid_from DATE NOT NULL,
        valid_to DATE NOT NULL,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

// Handle Add Coupon
if (isset($_POST['add_coupon'])) {
    csrfVerify();

    $code = strtoupper(trim($_POST['code']));
    $discount_type = $_POST['discount_type'] ?? '';
    if (!in_array($discount_type, ALLOWED_COUPON_TYPES, true)) {
        header('Location: coupons.php?error=invalid_type');
        exit;
    }
    $discount_value = (float)$_POST['discount_value'];
    $min_order_amount = (float)($_POST['min_order_amount'] ?? 0);
    $max_discount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
    $usage_limit = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
    $valid_from = $_POST['valid_from'];
    $valid_to = $_POST['valid_to'];
    
    $stmt = $pdo->prepare("
        INSERT INTO coupons (code, discount_type, discount_value, min_order_amount, max_discount, usage_limit, valid_from, valid_to)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$code, $discount_type, $discount_value, $min_order_amount, $max_discount, $usage_limit, $valid_from, $valid_to]);
    header('Location: coupons.php?added=1');
    exit;
}

// Handle Edit Coupon
if (isset($_POST['edit_coupon'])) {
    csrfVerify();

    $id = (int)$_POST['id'];
    $code = strtoupper(trim($_POST['code']));
    $discount_type = $_POST['discount_type'] ?? '';
    if (!in_array($discount_type, ALLOWED_COUPON_TYPES, true)) {
        header('Location: coupons.php?error=invalid_type');
        exit;
    }
    $discount_value = (float)$_POST['discount_value'];
    $min_order_amount = (float)($_POST['min_order_amount'] ?? 0);
    $max_discount = !empty($_POST['max_discount']) ? (float)$_POST['max_discount'] : null;
    $usage_limit = !empty($_POST['usage_limit']) ? (int)$_POST['usage_limit'] : null;
    $valid_from = $_POST['valid_from'];
    $valid_to = $_POST['valid_to'];
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    $stmt = $pdo->prepare("
        UPDATE coupons 
        SET code = ?, discount_type = ?, discount_value = ?, min_order_amount = ?, 
            max_discount = ?, usage_limit = ?, valid_from = ?, valid_to = ?, is_active = ?
        WHERE id = ?
    ");
    $stmt->execute([$code, $discount_type, $discount_value, $min_order_amount, $max_discount, $usage_limit, $valid_from, $valid_to, $is_active, $id]);
    header('Location: coupons.php?updated=1');
    exit;
}

// Handle Delete Coupon
if (isset($_GET['delete'])) {
    csrfVerifyGet();

    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
    header('Location: coupons.php?deleted=1');
    exit;
}

// Handle Toggle Status
if (isset($_GET['toggle'])) {
    csrfVerifyGet();

    $id = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
    header('Location: coupons.php');
    exit;
}

// Get all coupons with pagination
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$totalCoupons = (int)$pdo->query("SELECT COUNT(*) FROM coupons")->fetchColumn();
$totalPages   = max(1, (int)ceil($totalCoupons / $perPage));

$stmt = $pdo->prepare("SELECT * FROM coupons ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$coupons = $stmt->fetchAll();

// Get coupon for editing
$editCoupon = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $stmt->execute([$id]);
    $editCoupon = $stmt->fetch();
}

// Stats
$activeCoupons = $pdo->query("SELECT COUNT(*) FROM coupons WHERE is_active = 1 AND valid_to >= CURDATE()")->fetchColumn();
$expiredCoupons = $pdo->query("SELECT COUNT(*) FROM coupons WHERE valid_to < CURDATE()")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Coupons — VASTRA™ Admin</title>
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

        /* ─── MAIN CONTENT ─── */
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

        /* ── STATS GRID ── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 16px 20px;
            text-align: center;
            transition: all 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(44,24,16,0.06);
        }
        .stat-card .number {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            font-weight: 700;
            color: #6B1F2A;
        }
        .stat-card .label {
            font-size: 12px;
            color: #8A7A6A;
            margin-top: 2px;
            font-weight: 500;
            letter-spacing: 0.5px;
        }

        /* ── COUPON CARD ── */
        .coupon-card {
            background: #6B1F2A;
            border-radius: 8px;
            padding: 16px 20px;
            margin-bottom: 12px;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            transition: all 0.2s ease;
        }
        .coupon-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(107,31,42,0.2);
        }
        .coupon-card .code {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: 2px;
            background: rgba(255,255,255,0.12);
            padding: 4px 14px;
            border-radius: 4px;
            font-family: 'DM Sans', sans-serif;
            display: inline-block;
        }
        .coupon-card .discount {
            font-size: 16px;
            font-weight: 600;
            color: #C9A84C;
            margin-top: 4px;
        }
        .coupon-card .meta {
            font-size: 11px;
            opacity: 0.7;
            margin-top: 4px;
        }
        .coupon-card .right {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
        }

        .status-badge {
            display: inline-block;
            padding: 3px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-badge.active { background: #E8F5E9; color: #166534; }
        .status-badge.inactive { background: #FDE8E8; color: #DC2626; }
        .status-badge.expired { background: #F3F4F6; color: #6B7280; }

        /* ── ACTION BUTTONS ── */
        .action-group {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn-action {
            padding: 5px 14px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
            transition: all 0.15s;
            border: 1px solid transparent;
            font-family: 'DM Sans', sans-serif;
        }
        .btn-edit {
            background: #C9A84C;
            color: #2C1810;
        }
        .btn-edit:hover {
            background: #D4B85C;
            transform: translateY(-1px);
        }
        .btn-toggle {
            background: #4A6FA5;
            color: #fff;
        }
        .btn-toggle:hover {
            background: #3B5B8A;
            transform: translateY(-1px);
        }
        .btn-delete {
            background: #FDE8E8;
            border-color: #FECACA;
            color: #DC2626;
        }
        .btn-delete:hover {
            background: #FECACA;
            transform: translateY(-1px);
        }

        /* ── FORM ── */
        .form-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 24px 28px;
            margin-bottom: 24px;
        }
        .form-card h2 {
            font-size: 18px;
            font-weight: 600;
            color: #2C1810;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #E8DDD2;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px 20px;
        }
        .form-group {
            margin-bottom: 0;
        }
        .form-group label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: #4A3728;
            margin-bottom: 4px;
            letter-spacing: 0.3px;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 9px 14px;
            border: 1.5px solid #E8DDD2;
            border-radius: 6px;
            font-size: 13px;
            font-family: 'DM Sans', sans-serif;
            background: #FFFFFF;
            outline: none;
            transition: all 0.15s;
            color: #2C1810;
        }
        .form-group input:focus,
        .form-group select:focus {
            border-color: #C9A84C;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.12);
        }
        .form-group input::placeholder {
            color: #B8A99A;
        }
        .btn-submit {
            padding: 10px 28px;
            background: #6B1F2A;
            color: #fff;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s;
            font-family: 'DM Sans', sans-serif;
        }
        .btn-submit:hover {
            background: #4A1520;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(107,31,42,0.2);
        }
        .btn-cancel {
            padding: 10px 20px;
            background: #F5F0EA;
            color: #4A3728;
            border: 1px solid #E8DDD2;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 500;
            text-decoration: none;
            display: inline-block;
            margin-right: 8px;
            transition: all 0.15s;
        }
        .btn-cancel:hover {
            background: #EDE5DB;
        }
        .form-actions {
            text-align: right;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #E8DDD2;
        }

        /* ── TABLE CARD ── */
        .table-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            overflow: hidden;
        }
        .table-card .table-header {
            padding: 16px 22px;
            border-bottom: 1px solid #E8DDD2;
            background: #FAF6F0;
        }
        .table-card .table-header h3 {
            font-size: 15px;
            font-weight: 600;
            color: #2C1810;
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #8A7A6A;
        }
        .empty-state .icon {
            font-size: 32px;
            display: block;
            margin-bottom: 8px;
        }
        .empty-state p {
            font-size: 14px;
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
            .form-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
            .admin-content {
                padding: 16px;
            }
            .page-header h1 {
                font-size: 20px;
            }
            .form-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .form-card {
                padding: 16px 18px;
            }
            .coupon-card {
                flex-direction: column;
                align-items: stretch;
            }
            .coupon-card .right {
                align-items: flex-start;
            }
            .page-header {
                flex-wrap: wrap;
                gap: 8px;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 8px;
            }
            .stat-card {
                padding: 12px 14px;
            }
            .stat-card .number {
                font-size: 20px;
            }
            .admin-content {
                padding: 12px;
            }
            .page-header h1 {
                font-size: 18px;
            }
            .coupon-card .code {
                font-size: 15px;
            }
            .action-group {
                flex-wrap: wrap;
            }
            .form-card {
                padding: 14px;
            }
            .form-card h2 {
                font-size: 16px;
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
            <h1>Coupons <small>· Manage promotions</small></h1>
            <span class="count"><?= $totalCoupons ?> coupons</span>
        </div>

        <!-- ─── ALERTS ─── -->
        <?php if (isset($_GET['added'])): ?>
            <div class="alert alert-success">✅ Coupon added successfully!</div>
        <?php endif; ?>
        <?php if (isset($_GET['updated'])): ?>
            <div class="alert alert-success">✅ Coupon updated successfully!</div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">✅ Coupon deleted successfully!</div>
        <?php endif; ?>

        <!-- ─── STATS ─── -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="number"><?= $totalCoupons ?></div>
                <div class="label">Total Coupons</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $activeCoupons ?></div>
                <div class="label">Active</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $expiredCoupons ?></div>
                <div class="label">Expired</div>
            </div>
            <div class="stat-card">
                <div class="number">🎟️</div>
                <div class="label">Promotions</div>
            </div>
        </div>

        <!-- ─── FORM ─── -->
        <div class="form-card">
            <h2><?= $editCoupon ? '✏️ Edit Coupon' : '➕ Add New Coupon' ?></h2>
            <form method="POST">
                <?php csrfField(); ?>
                <?php if ($editCoupon): ?>
                    <input type="hidden" name="id" value="<?= $editCoupon['id'] ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Coupon Code *</label>
                        <input type="text" name="code" required value="<?= htmlspecialchars($editCoupon['code'] ?? '') ?>" placeholder="e.g. SUMMER25">
                    </div>
                    <div class="form-group">
                        <label>Discount Type</label>
                        <select name="discount_type">
                            <option value="percentage" <?= ($editCoupon['discount_type'] ?? 'percentage') == 'percentage' ? 'selected' : '' ?>>Percentage (%)</option>
                            <option value="fixed" <?= ($editCoupon['discount_type'] ?? '') == 'fixed' ? 'selected' : '' ?>>Fixed Amount (₹)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Discount Value *</label>
                        <input type="number" step="0.01" name="discount_value" required value="<?= $editCoupon['discount_value'] ?? '' ?>" placeholder="e.g. 10 or 100">
                    </div>
                    <div class="form-group">
                        <label>Min Order (₹)</label>
                        <input type="number" step="0.01" name="min_order_amount" value="<?= $editCoupon['min_order_amount'] ?? 0 ?>" placeholder="0 = no minimum">
                    </div>
                    <div class="form-group">
                        <label>Max Discount (₹)</label>
                        <input type="number" step="0.01" name="max_discount" value="<?= $editCoupon['max_discount'] ?? '' ?>" placeholder="Leave empty for no limit">
                    </div>
                    <div class="form-group">
                        <label>Usage Limit</label>
                        <input type="number" name="usage_limit" value="<?= $editCoupon['usage_limit'] ?? '' ?>" placeholder="Leave empty for unlimited">
                    </div>
                    <div class="form-group">
                        <label>Valid From *</label>
                        <input type="date" name="valid_from" required value="<?= $editCoupon['valid_from'] ?? date('Y-m-d') ?>">
                    </div>
                    <div class="form-group">
                        <label>Valid To *</label>
                        <input type="date" name="valid_to" required value="<?= $editCoupon['valid_to'] ?? date('Y-m-d', strtotime('+30 days')) ?>">
                    </div>
                    <?php if ($editCoupon): ?>
                        <div class="form-group">
                            <label>Status</label>
                            <select name="is_active">
                                <option value="1" <?= ($editCoupon['is_active'] ?? 1) ? 'selected' : '' ?>>Active</option>
                                <option value="0" <?= (isset($editCoupon['is_active']) && !$editCoupon['is_active']) ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-actions">
                    <?php if ($editCoupon): ?>
                        <a href="<?= url("admin/coupons.php") ?>" class="btn-cancel">Cancel</a>
                    <?php endif; ?>
                    <button type="submit" name="<?= $editCoupon ? 'edit_coupon' : 'add_coupon' ?>" class="btn-submit">
                        <?= $editCoupon ? '✏️ Update Coupon' : '➕ Add Coupon' ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- ─── COUPONS LIST ─── -->
        <div class="table-card">
            <div class="table-header">
                <h3>All Coupons</h3>
            </div>
            
            <div style="padding:16px 20px;">
                <?php if (empty($coupons)): ?>
                    <div class="empty-state">
                        <span class="icon">🎟️</span>
                        <p>No coupons yet. Create your first coupon above!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($coupons as $c): 
                        $validTo = $c['valid_to'] ?? date('Y-m-d');
                        $isExpired = strtotime($validTo) < time();
                        $isActiveCoupon = isset($c['is_active']) ? $c['is_active'] : 1;
                        $status = $isExpired ? 'expired' : ($isActiveCoupon ? 'active' : 'inactive');
                        $discountType = $c['discount_type'] ?? 'percentage';
                        $discountValue = $c['discount_value'] ?? 0;
                        $minAmount = $c['min_order_amount'] ?? 0;
                        $validFrom = $c['valid_from'] ?? date('Y-m-d');
                        $usageLimit = $c['usage_limit'] ?? null;
                        $usedCount = $c['used_count'] ?? 0;
                    ?>
                        <div class="coupon-card">
                            <div>
                                <div>
                                    <span class="code"><?= htmlspecialchars($c['code']) ?></span>
                                    <span class="status-badge <?= $status ?>"><?= ucfirst($status) ?></span>
                                </div>
                                <div class="discount">
                                    <?php if ($discountType == 'percentage'): ?>
                                        <?= $discountValue ?>% OFF
                                    <?php else: ?>
                                        ₹<?= number_format($discountValue) ?> OFF
                                    <?php endif; ?>
                                    <?php if ($minAmount > 0): ?>
                                        <span style="font-size:11px; opacity:0.7;">(Min ₹<?= number_format($minAmount) ?>)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="meta">
                                    <?= date('d M Y', strtotime($validFrom)) ?> → <?= date('d M Y', strtotime($validTo)) ?>
                                    <?php if ($usageLimit): ?>
                                        • Used: <?= $usedCount ?>/<?= $usageLimit ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="right">
                                <div class="action-group">
                                    <a href="?edit=<?= $c['id'] ?>" class="btn-action btn-edit">Edit</a>
                                    <a href="?toggle=<?= $c['id'] ?>&<?= csrfQueryParam() ?>" class="btn-action btn-toggle">Toggle</a>
                                    <a href="?delete=<?= $c['id'] ?>&<?= csrfQueryParam() ?>" class="btn-action btn-delete" onclick="return confirm('Delete this coupon?')">Delete</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- ─── PAGINATION ─── -->
        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?page=<?= $p ?>" class="<?= $p === $page ? 'active' : '' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </main>
</div>

</body>
</html>