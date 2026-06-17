<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();

// Fix existing table structure
try {
    // Check and add missing columns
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
    
    // Fix existing NULL values
    $pdo->exec("UPDATE coupons SET discount_type = 'percentage' WHERE discount_type IS NULL");
    $pdo->exec("UPDATE coupons SET discount_value = 10 WHERE discount_value IS NULL OR discount_value = 0");
    $pdo->exec("UPDATE coupons SET valid_from = CURDATE() WHERE valid_from IS NULL");
    $pdo->exec("UPDATE coupons SET valid_to = DATE_ADD(CURDATE(), INTERVAL 30 DAY) WHERE valid_to IS NULL");
    $pdo->exec("UPDATE coupons SET is_active = 1 WHERE is_active IS NULL");
    
} catch (PDOException $e) {
    // Table might not exist yet
}

// Create full table if not exists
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
    csrfVerify(); // dies with 403 if token missing/invalid

    $code = strtoupper(trim($_POST['code']));
    $discount_type = $_POST['discount_type'];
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
    csrfVerify(); // dies with 403 if token missing/invalid

    $id = (int)$_POST['id'];
    $code = strtoupper(trim($_POST['code']));
    $discount_type = $_POST['discount_type'];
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
    csrfVerifyGet(); // dies with 403 if token missing/invalid

    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$id]);
    header('Location: coupons.php?deleted=1');
    exit;
}

// Handle Toggle Status
if (isset($_GET['toggle'])) {
    csrfVerifyGet(); // dies with 403 if token missing/invalid

    $id = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([$id]);
    header('Location: coupons.php');
    exit;
}

// Get all coupons
$coupons = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC")->fetchAll();

// Get coupon for editing
$editCoupon = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $stmt->execute([$id]);
    $editCoupon = $stmt->fetch();
}

// Stats
$totalCoupons = $pdo->query("SELECT COUNT(*) FROM coupons")->fetchColumn();
$activeCoupons = $pdo->query("SELECT COUNT(*) FROM coupons WHERE is_active = 1 AND valid_to >= CURDATE()")->fetchColumn();
$expiredCoupons = $pdo->query("SELECT COUNT(*) FROM coupons WHERE valid_to < CURDATE()")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Coupons - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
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
        .coupon-card {
            background: linear-gradient(135deg, #6B1F2A 0%, #4A1520 100%);
            border-radius: 12px;
            padding: 15px 20px;
            margin-bottom: 15px;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        .coupon-code {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 2px;
            background: rgba(255,255,255,0.2);
            padding: 5px 15px;
            border-radius: 50px;
            font-family: monospace;
            display: inline-block;
            margin-bottom: 8px;
        }
        .coupon-discount {
            font-size: 18px;
            font-weight: bold;
            color: #C9A84C;
        }
        .coupon-dates {
            font-size: 11px;
            opacity: 0.8;
        }
        .coupon-actions {
            display: flex;
            gap: 10px;
        }
        .btn-coupon {
            padding: 5px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
        }
        .form-card {
            background: white;
            border: 1px solid #E8DCCC;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #4A3728;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #E8DCCC;
            border-radius: 6px;
        }
        .btn-submit {
            background: #6B1F2A;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }
        .status-active {
            background: #E8F5E9;
            color: #2E7D32;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 11px;
            display: inline-block;
        }
        .status-inactive {
            background: #FFEBEE;
            color: #C62828;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 11px;
            display: inline-block;
        }
        .status-expired {
            background: #EEEEEE;
            color: #999;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 11px;
            display: inline-block;
        }
        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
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
        <a href="/vastra/admin/coupons.php" class="active">🎟️ Coupons</a>
        <a href="/vastra/admin/analytics.php">📈 Analytics</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">🎟️ Coupon Management</h1>

        <?php if (isset($_GET['added'])): ?>
            <div class="alert-success">✅ Coupon added successfully!</div>
        <?php endif; ?>
        <?php if (isset($_GET['updated'])): ?>
            <div class="alert-success">✅ Coupon updated successfully!</div>
        <?php endif; ?>
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert-success">✅ Coupon deleted successfully!</div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $totalCoupons ?></div>
                <div class="stat-label">Total Coupons</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $activeCoupons ?></div>
                <div class="stat-label">Active Coupons</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $expiredCoupons ?></div>
                <div class="stat-label">Expired</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">🎟️</div>
                <div class="stat-label">Promotions</div>
            </div>
        </div>

        <!-- Add/Edit Coupon Form -->
        <div class="form-card">
            <h2 style="margin-bottom: 20px; color: #4A3728;"><?= $editCoupon ? '✏️ Edit Coupon' : '➕ Add New Coupon' ?></h2>
            <form method="POST">
                <?php csrfField(); ?>
                <?php if ($editCoupon): ?>
                    <input type="hidden" name="id" value="<?= $editCoupon['id'] ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Coupon Code *</label>
                        <input type="text" name="code" required value="<?= htmlspecialchars($editCoupon['code'] ?? '') ?>" placeholder="e.g., SUMMER25">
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
                        <input type="number" step="0.01" name="discount_value" required value="<?= $editCoupon['discount_value'] ?? '' ?>" placeholder="e.g., 10 or 100">
                    </div>
                    <div class="form-group">
                        <label>Min Order Amount (₹)</label>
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
                <div style="text-align: right; margin-top: 20px;">
                    <?php if ($editCoupon): ?>
                        <a href="/vastra/admin/coupons.php" style="background: #999; color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none; margin-right: 10px;">Cancel</a>
                    <?php endif; ?>
                    <button type="submit" name="<?= $editCoupon ? 'edit_coupon' : 'add_coupon' ?>" class="btn-submit">
                        <?= $editCoupon ? '✏️ Update Coupon' : '➕ Add Coupon' ?>
                    </button>
                </div>
            </form>
        </div>

        <!-- Coupons List -->
        <div class="admin-card">
            <h2 style="margin-bottom: 20px;">📋 All Coupons</h2>
            
            <?php if (empty($coupons)): ?>
                <p style="padding: 40px; text-align: center; color: #999;">No coupons yet. Create your first coupon above!</p>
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
                            <div class="coupon-code"><?= htmlspecialchars($c['code']) ?></div>
                            <div class="coupon-discount">
                                <?php if ($discountType == 'percentage'): ?>
                                    <?= $discountValue ?>% OFF
                                <?php else: ?>
                                    ₹<?= number_format($discountValue) ?> OFF
                                <?php endif; ?>
                                <?php if ($minAmount > 0): ?>
                                    <span style="font-size: 11px;">(Min ₹<?= number_format($minAmount) ?>)</span>
                                <?php endif; ?>
                            </div>
                            <div class="coupon-dates">
                                Valid: <?= date('d M Y', strtotime($validFrom)) ?> - <?= date('d M Y', strtotime($validTo)) ?>
                                <?php if ($usageLimit): ?>
                                    | Used: <?= $usedCount ?>/<?= $usageLimit ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div>
                            <div style="margin-bottom: 8px;">
                                <span class="status-<?= $status ?>"><?= ucfirst($status) ?></span>
                            </div>
                            <div class="coupon-actions">
                                <a href="?edit=<?= $c['id'] ?>" class="btn-coupon" style="background: #C9A84C; color: #4A1520;">✏️ Edit</a>
                                <a href="?toggle=<?= $c['id'] ?>&<?= csrfQueryParam() ?>" class="btn-coupon" style="background: #2196F3; color: white;">🔄 Toggle</a>
                                <a href="?delete=<?= $c['id'] ?>&<?= csrfQueryParam() ?>" class="btn-coupon" style="background: #C62828; color: white;" onclick="return confirm('Delete coupon <?= $c['code'] ?>?')">🗑️ Delete</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>

</body>
</html>