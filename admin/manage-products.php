<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();

// Delete product
if (isset($_GET['delete'])) {
    csrfVerifyGet(); // dies with 403 if token missing/invalid

    $id = (int)$_GET['delete'];
    
    // Get image to delete file
    $stmt = $pdo->prepare("SELECT image FROM sarees WHERE id = ?");
    $stmt->execute([$id]);
    $saree = $stmt->fetch();
    
    if ($saree && $saree['image'] && !filter_var($saree['image'], FILTER_VALIDATE_URL)) {
        $imagePath = __DIR__ . '/../uploads/sarees/' . $saree['image'];
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }
    
    $pdo->prepare("DELETE FROM sarees WHERE id = ?")->execute([$id]);
    header('Location: manage-products.php?deleted=1');
    exit;
}

// Toggle availability
if (isset($_GET['toggle'])) {
    csrfVerifyGet(); // dies with 403 if token missing/invalid

    $id = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE sarees SET available = NOT available WHERE id = ?")->execute([$id]);
    header('Location: manage-products.php');
    exit;
}

// Get all products
$stmt = $pdo->query("SELECT * FROM sarees ORDER BY created_at DESC");
$products = $stmt->fetchAll();

$totalProducts = count($products);
$availableCount = $pdo->query("SELECT COUNT(*) FROM sarees WHERE available = 1")->fetchColumn();
$unavailableCount = $pdo->query("SELECT COUNT(*) FROM sarees WHERE available = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Sarees - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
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
        .product-image {
            width: 50px;
            height: 60px;
            object-fit: cover;
            border-radius: 6px;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-available {
            background: #E8F5E9;
            color: #2E7D32;
        }
        .status-unavailable {
            background: #FFEBEE;
            color: #C62828;
        }
        .badge-tag {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 50px;
            font-size: 9px;
            font-weight: 600;
            margin-left: 5px;
        }
        .badge-new {
            background: #E8F5E9;
            color: #2E7D32;
        }
        .badge-popular {
            background: #FFF3E0;
            color: #E67E22;
        }
        .badge-premium {
            background: #6B1F2A;
            color: white;
        }
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        .btn-action {
            padding: 4px 10px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 11px;
            display: inline-block;
        }
        .btn-view {
            background: #FDF9F5;
            border: 1px solid #E8DCCC;
            color: #4A3728;
        }
        .btn-toggle {
            background: #FFF3E0;
            color: #E67E22;
            border: none;
        }
        .btn-delete {
            background: #FFEBEE;
            color: #C62828;
            border: none;
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="/vastra/admin/dashboard.php">📊 Dashboard</a>
       <a href="/vastra/admin/contact-messages.php">✉️ Messages</a>
        <a href="/vastra/admin/manage-products.php" class="active">🥻 Sarees</a>
        <a href="/vastra/admin/add-product.php">➕ Add Saree</a>
        <a href="/vastra/admin/orders.php">📦 Orders</a>
        <a href="/vastra/admin/users.php">👥 Users</a>
            <a href="/vastra/admin/calendar-view.php">📅 Calendar</a>
        <a href="/vastra/admin/return-management.php">🔄 Returns</a>
        <a href="/vastra/admin/rental-reports.php">📋 Reports</a>
        <a href="/vastra/admin/coupons.php">🎟️ Coupons</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
            <h1 class="admin-title" style="margin:0;">🥻 Manage Sarees</h1>
            <a href="/vastra/admin/add-product.php" style="background: #6B1F2A; color: white; padding: 10px 20px; border-radius: 50px; text-decoration: none;">+ Add New</a>
        </div>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert-success">✅ Saree deleted successfully.</div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $totalProducts ?></div>
                <div class="stat-label">Total Sarees</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $availableCount ?></div>
                <div class="stat-label">Available</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $unavailableCount ?></div>
                <div class="stat-label">Unavailable</div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="admin-card">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Occasion</th>
                            <th>Fabric</th>
                            <th>Price/Day</th>
                            <th>Deposit</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:60px;">
                                    🥻 No sarees found. <a href="/vastra/admin/add-product.php">Add your first saree</a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p):
                                $img = $p['image'];
                                $src = (!empty($img) && filter_var($img, FILTER_VALIDATE_URL)) ? $img : '/vastra/uploads/sarees/' . $img;
                            ?>
                                <tr>
                                    <td>
                                        <img src="<?= htmlspecialchars($src) ?>" 
                                             class="product-image" 
                                             onerror="this.src='https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=100'">
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($p['name']) ?>
                                        <?php if ($p['badge']): ?>
                                            <span class="badge-tag badge-<?= strtolower($p['badge']) ?>"><?= $p['badge'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['occasion'] ?: '-') ?></td>
                                    <td><?= htmlspecialchars($p['fabric'] ?: '-') ?></td>
                                    <td>₹<?= number_format($p['price_per_day']) ?></td>
                                    <td>₹<?= number_format($p['deposit_amount']) ?></td>
                                    <td>
                                        <span class="status-badge status-<?= $p['available'] ? 'available' : 'unavailable' ?>">
                                            <?= $p['available'] ? 'Available' : 'Unavailable' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="/vastra/product.php?id=<?= $p['id'] ?>" class="btn-action btn-view" target="_blank">👁️ View</a>
                                            <a href="?toggle=<?= $p['id'] ?>&<?= csrfQueryParam() ?>" class="btn-action btn-toggle">🔄 Toggle</a>
                                            <a href="?delete=<?= $p['id'] ?>&<?= csrfQueryParam() ?>" class="btn-action btn-delete" onclick="return confirm('Delete <?= htmlspecialchars($p['name']) ?>?')">🗑️ Delete</a>
                                        </div>
                                    </td>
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