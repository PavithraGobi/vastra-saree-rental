<?php
require_once '../config/db.php';
require_once '../config/app.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();
$admin_active = 'products';

// Delete product
if (isset($_GET['delete'])) {
    csrfVerifyGet();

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
    csrfVerifyGet();

    $id = (int)$_GET['toggle'];
    $pdo->prepare("UPDATE sarees SET available = NOT available WHERE id = ?")->execute([$id]);
    header('Location: manage-products.php');
    exit;
}

// Get all products (paginated)
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;
$offset  = ($page - 1) * $perPage;

$totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM sarees")->fetchColumn();
$totalPages    = max(1, (int)ceil($totalProducts / $perPage));

$stmt = $pdo->prepare("SELECT * FROM sarees ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->bindValue(1, $perPage, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

$availableCount   = (int)$pdo->query("SELECT COUNT(*) FROM sarees WHERE available = 1")->fetchColumn();
$unavailableCount = (int)$pdo->query("SELECT COUNT(*) FROM sarees WHERE available = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Products — VASTRA™ Admin</title>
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

        /* ── HEADER ── */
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
        .page-header .btn-add {
            padding: 10px 24px;
            background: #6B1F2A;
            color: #fff;
            border-radius: 4px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s;
            font-family: 'DM Sans', sans-serif;
        }
        .page-header .btn-add:hover {
            background: #4A1520;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(107,31,42,0.2);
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
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            padding: 16px 20px;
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

        /* ── TABLE ── */
        .table-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            overflow: hidden;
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
            border-bottom: 1px solid #E8DDD2;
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

        /* ── PRODUCT IMAGE ── */
        .product-image {
            width: 48px;
            height: 56px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #EDE5DB;
        }

        /* ── BADGE ── */
        .badge-tag {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            margin-left: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-new { background: #E8F5E9; color: #2E7D32; }
        .badge-popular { background: #FFF3E0; color: #E67E22; }
        .badge-premium { background: #6B1F2A; color: #F5F0EA; }

        /* ── STATUS BADGE ── */
        .status-badge {
            display: inline-block;
            padding: 3px 14px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-available { background: #E8F5E9; color: #166534; }
        .status-unavailable { background: #FDE8E8; color: #DC2626; }

        /* ── ACTION BUTTONS ── */
        .action-group {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        .btn-action {
            padding: 5px 12px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 11px;
            font-weight: 500;
            display: inline-block;
            transition: all 0.15s;
            border: 1px solid transparent;
            font-family: 'DM Sans', sans-serif;
        }
        .btn-view {
            background: #F5F0EA;
            border-color: #E8DDD2;
            color: #4A3728;
        }
        .btn-view:hover {
            background: #EDE5DB;
            transform: translateY(-1px);
        }
        .btn-toggle {
            background: #FFFBEB;
            border-color: #FDE68A;
            color: #B45309;
        }
        .btn-toggle:hover {
            background: #FDE68A;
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
        .empty-state a {
            color: #6B1F2A;
            font-weight: 600;
            text-decoration: none;
        }
        .empty-state a:hover {
            color: #C9A84C;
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
            .page-header .btn-add {
                font-size: 12px;
                padding: 8px 16px;
            }
            .admin-table {
                font-size: 12px;
            }
            .admin-table th,
            .admin-table td {
                padding: 10px 12px;
            }
            .product-image {
                width: 40px;
                height: 48px;
            }
            .action-group {
                flex-direction: column;
                gap: 4px;
            }
            .btn-action {
                text-align: center;
                padding: 4px 10px;
                font-size: 10px;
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
            .page-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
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
            .page-header .btn-add {
                width: 100%;
                text-align: center;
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
            <h1>Products <small>· Manage inventory</small></h1>
            <a href="<?= url("admin/add-product.php") ?>" class="btn-add">+ Add Product</a>
        </div>

        <!-- ─── ALERT ─── -->
        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-success">✅ Product deleted successfully.</div>
        <?php endif; ?>

        <!-- ─── STATS ─── -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="number"><?= $totalProducts ?></div>
                <div class="label">Total Products</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $availableCount ?></div>
                <div class="label">Available</div>
            </div>
            <div class="stat-card">
                <div class="number"><?= $unavailableCount ?></div>
                <div class="label">Unavailable</div>
            </div>
        </div>

        <!-- ─── TABLE ─── -->
        <div class="table-card">
            <div style="overflow-x:auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Name</th>
                            <th>Occasion</th>
                            <th>Fabric</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <span class="icon">📦</span>
                                        <p>No products yet. <a href="<?= url("admin/add-product.php") ?>">Add your first product</a></p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td>
                                        <img src="<?= htmlspecialchars($p['image'] ? (str_starts_with($p['image'], 'http') ? $p['image'] : url('uploads/sarees/') . $p['image']) : asset('placeholder.jpg')) ?>" 
                                             class="product-image" 
                                             onerror="this.src='https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=100'">
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($p['name']) ?>
                                        <?php if ($p['badge']): ?>
                                            <span class="badge-tag badge-<?= strtolower($p['badge']) ?>">
                                                <?= htmlspecialchars($p['badge']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['occasion'] ?: '-') ?></td>
                                    <td><?= htmlspecialchars($p['fabric'] ?: '-') ?></td>
                                    <td><strong style="color:#6B1F2A;">₹<?= number_format($p['price_per_day']) ?></strong><small style="color:#8A7A6A;font-size:10px;">/day</small></td>
                                    <td>
                                        <span class="status-badge status-<?= $p['available'] ? 'available' : 'unavailable' ?>">
                                            <?= $p['available'] ? 'Available' : 'Unavailable' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-group">
                                            <a href="<?= url('product.php?id=' . ($p['id'])) ?>" class="btn-action btn-view" target="_blank">View</a>
                                            <a href="?toggle=<?= $p['id'] ?>&<?= csrfQueryParam() ?>" class="btn-action btn-toggle">Toggle</a>
                                            <a href="?delete=<?= $p['id'] ?>&<?= csrfQueryParam() ?>" class="btn-action btn-delete" onclick="return confirm('Delete <?= htmlspecialchars($p['name']) ?>?')">Delete</a>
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