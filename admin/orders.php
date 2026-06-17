<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();

// Update order status
if (isset($_POST['update_status'])) {
    csrfVerify(); // CSRF protection for POST
    
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    
    $stmt = $pdo->prepare("UPDATE rentals SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);
    header('Location: orders.php?updated=1');
    exit;
}

// Get all orders with calculated days
$stmt = $pdo->query("
    SELECT r.*, 
           u.name as user_name, 
           u.email, 
           s.name as saree_name, 
           s.image,
           DATEDIFF(r.rental_to, r.rental_from) as rental_days
    FROM rentals r 
    JOIN users u ON r.user_id = u.id 
    JOIN sarees s ON r.saree_id = s.id 
    ORDER BY r.created_at DESC
");
$orders = $stmt->fetchAll();

// Status counts
$pending = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'pending'")->fetchColumn();
$approved = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'approved'")->fetchColumn();
$confirmed = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'confirmed'")->fetchColumn();
$active = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'active'")->fetchColumn();
$completed = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'completed'")->fetchColumn();
$cancelled = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'cancelled'")->fetchColumn();
$returnRequested = $pdo->query("SELECT COUNT(*) FROM rentals WHERE status = 'return_requested'")->fetchColumn();

$totalOrders = count($orders);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Orders - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        .status-filter {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 600;
        }
        .status-pending { background: #FFF3E0; color: #E67E22; }
        .status-approved { background: #E8F5E9; color: #2E7D32; }
        .status-confirmed { background: #E3F2FD; color: #1565C0; }
        .status-active { background: #E8F5E9; color: #2E7D32; }
        .status-completed { background: #E0F2F1; color: #00695C; }
        .status-cancelled { background: #FFEBEE; color: #C62828; }
        .status-return_requested { background: #FFF8E1; color: #F57C00; }
        .filter-btn {
            padding: 8px 20px;
            border-radius: 50px;
            text-decoration: none;
            background: #FDF9F5;
            border: 1px solid #E8DCCC;
            color: #4A3728;
            font-size: 13px;
        }
        .filter-btn.active {
            background: #6B1F2A;
            color: white;
            border-color: #6B1F2A;
        }
        .order-image {
            width: 45px;
            height: 55px;
            object-fit: cover;
            border-radius: 6px;
        }
        .status-select {
            padding: 5px 10px;
            border-radius: 6px;
            border: 1px solid #E8DCCC;
            background: white;
            font-size: 12px;
        }
        .btn-update {
            background: #6B1F2A;
            color: white;
            border: none;
            padding: 5px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11px;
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
        <a href="/vastra/admin/orders.php" class="active">📦 Orders</a>
        <a href="/vastra/admin/users.php">👥 Users</a>
        <a href="/vastra/admin/calendar-view.php">📅 Calendar</a>
        <a href="/vastra/admin/return-management.php">🔄 Returns</a>
        <a href="/vastra/admin/rental-reports.php">📋 Reports</a>
        <a href="/vastra/admin/coupons.php">🎟️ Coupons</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">📦 Orders Management</h1>

        <?php if (isset($_GET['updated'])): ?>
            <div class="alert-success">✅ Order status updated successfully.</div>
        <?php endif; ?>

        <!-- Status Summary -->
        <div class="status-filter">
            <a href="?status=all" class="filter-btn <?= !isset($_GET['status']) || $_GET['status'] == 'all' ? 'active' : '' ?>">All (<?= $totalOrders ?>)</a>
            <a href="?status=pending" class="filter-btn <?= isset($_GET['status']) && $_GET['status'] == 'pending' ? 'active' : '' ?>">Pending (<?= $pending ?>)</a>
            <a href="?status=confirmed" class="filter-btn <?= isset($_GET['status']) && $_GET['status'] == 'confirmed' ? 'active' : '' ?>">Confirmed (<?= $confirmed ?>)</a>
            <a href="?status=active" class="filter-btn <?= isset($_GET['status']) && $_GET['status'] == 'active' ? 'active' : '' ?>">Active (<?= $active ?>)</a>
            <a href="?status=return_requested" class="filter-btn <?= isset($_GET['status']) && $_GET['status'] == 'return_requested' ? 'active' : '' ?>">Return Requested (<?= $returnRequested ?>)</a>
            <a href="?status=completed" class="filter-btn <?= isset($_GET['status']) && $_GET['status'] == 'completed' ? 'active' : '' ?>">Completed (<?= $completed ?>)</a>
            <a href="?status=cancelled" class="filter-btn <?= isset($_GET['status']) && $_GET['status'] == 'cancelled' ? 'active' : '' ?>">Cancelled (<?= $cancelled ?>)</a>
        </div>

        <!-- Orders Table -->
        <div class="admin-card">
            <div class="admin-table-wrap" style="overflow-x: auto;">
                <table class="admin-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--cream); border-bottom: 2px solid var(--border);">
                            <th style="padding: 14px; text-align: left;">ID</th>
                            <th style="padding: 14px; text-align: left;">Saree</th>
                            <th style="padding: 14px; text-align: left;">Customer</th>
                            <th style="padding: 14px; text-align: left;">Rental Dates</th>
                            <th style="padding: 14px; text-align: left;">Days</th>
                            <th style="padding: 14px; text-align: left;">Amount</th>
                            <th style="padding: 14px; text-align: left;">Status</th>
                            <th style="padding: 14px; text-align: left;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" style="text-align:center; padding:60px;">📦 No orders found.</td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $status_filter = $_GET['status'] ?? 'all';
                            foreach ($orders as $order):
                                if ($status_filter != 'all' && $order['status'] != $status_filter) continue;
                                $days = $order['rental_days'] ?? 1;
                            ?>
                                <tr style="border-bottom: 1px solid var(--border);">
                                    <td style="padding: 14px;">#<?= $order['id'] ?></td>
                                    <td style="padding: 14px;">
                                        <img src="/vastra/uploads/sarees/<?= htmlspecialchars($order['image']) ?>" 
                                             class="order-image" 
                                             onerror="this.src='https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=100'">
                                        <div style="font-size:12px; margin-top:5px;"><?= htmlspecialchars($order['saree_name']) ?></div>
                                    </td>
                                    <td style="padding: 14px;">
                                        <div style="font-weight:600;"><?= htmlspecialchars($order['user_name']) ?></div>
                                        <div style="font-size:11px; color:#999;"><?= htmlspecialchars($order['email']) ?></div>
                                    </td>
                                    <td style="padding: 14px;">
                                        <div><strong>From:</strong> <?= date('d M Y', strtotime($order['rental_from'])) ?></div>
                                        <div><strong>To:</strong> <?= date('d M Y', strtotime($order['rental_to'])) ?></div>
                                    </td>
                                    <td style="padding: 14px;"><?= $days ?> day(s)</td>
                                    <td style="padding: 14px;">
                                        ₹<?= number_format($order['total_amount']) ?>
                                        <div style="font-size:10px; color:#999;">Deposit: ₹<?= number_format($order['deposit_amount']) ?></div>
                                    </td>
                                    <td style="padding: 14px;">
                                        <span class="status-badge status-<?= $order['status'] ?>">
                                            <?= ucfirst(str_replace('_', ' ', $order['status'])) ?>
                                        </span>
                                    </td>
                                    <td style="padding: 14px;">
                                        <form method="POST" style="display:flex; gap:5px;">
                                            <?php csrfField(); ?>
                                            <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                            <select name="status" class="status-select">
                                                <option value="pending" <?= $order['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="confirmed" <?= $order['status'] == 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                                <option value="active" <?= $order['status'] == 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="return_requested" <?= $order['status'] == 'return_requested' ? 'selected' : '' ?>>Return Requested</option>
                                                <option value="completed" <?= $order['status'] == 'completed' ? 'selected' : '' ?>>Completed</option>
                                                <option value="cancelled" <?= $order['status'] == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                            <button type="submit" name="update_status" class="btn-update">Update</button>
                                        </form>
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