<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();

// Process return
if (isset($_POST['process_return'])) {
    csrfVerify(); // CSRF protection for POST
    
    $rental_id = (int)$_POST['rental_id'];
    $damage_charges = (int)($_POST['damage_charges'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    $stmt = $pdo->prepare("
        UPDATE rentals 
        SET status = 'completed', 
            damage_charges = ?,
            return_notes = ?
        WHERE id = ?
    ");
    $stmt->execute([$damage_charges, $notes, $rental_id]);
    header('Location: return-management.php?success=1');
    exit;
}

// Get active rentals (approved but not returned)
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, u.phone, s.name as saree_name, s.deposit_amount
    FROM rentals r
    JOIN users u ON r.user_id = u.id
    JOIN sarees s ON r.saree_id = s.id
    WHERE r.status IN ('active', 'approved')
    ORDER BY r.rental_to ASC
");
$activeRentals = $stmt->fetchAll();

// Get recent returns (completed rentals) - Using created_at as fallback
$stmt = $pdo->query("
    SELECT r.*, u.name as user_name, s.name as saree_name
    FROM rentals r
    JOIN users u ON r.user_id = u.id
    JOIN sarees s ON r.saree_id = s.id
    WHERE r.status = 'completed'
    ORDER BY r.created_at DESC
    LIMIT 10
");
$recentReturns = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Return Management - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        .overdue {
            background: #FFEBEE !important;
        }
        .return-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
        }
        .return-form input, .return-form textarea {
            padding: 5px 8px;
            border: 1px solid #E8DCCC;
            border-radius: 4px;
            font-size: 12px;
        }
        .btn-return {
            background: #2E7D32;
            color: white;
            padding: 5px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .deposit-return {
            color: #2E7D32;
            font-weight: bold;
        }
        .return-date {
            font-size: 12px;
            color: #666;
        }
        .status-active {
            background: #E8F5E9;
            color: #2E7D32;
            padding: 3px 10px;
            border-radius: 12px;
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
        <a href="/vastra/admin/orders.php">📦 Orders</a>
        <a href="/vastra/admin/users.php">👥 Users</a>
        <a href="/vastra/admin/calendar-view.php">📅 Calendar</a>
        <a href="/vastra/admin/return-management.php" class="active">🔄 Returns</a>
        <a href="/vastra/admin/rental-reports.php">📋 Reports</a>
        <a href="/vastra/admin/coupons.php">🎟️ Coupons</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <h1 class="admin-title">🔄 Return Management</h1>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">✅ Return processed successfully!</div>
        <?php endif; ?>

        <!-- Active Rentals -->
        <div class="admin-card">
            <h2 style="margin-bottom: 20px;">📦 Active Rentals (Ready for Return)</h2>
            
            <?php if (empty($activeRentals)): ?>
                <p style="padding: 40px; text-align: center; color: #999;">No active rentals at the moment.</p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Saree</th>
                                <th>Return Date</th>
                                <th>Deposit</th>
                                <th>Process Return</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeRentals as $r):
                                $isOverdue = strtotime($r['rental_to']) < time();
                            ?>
                                <tr class="<?= $isOverdue ? 'overdue' : '' ?>">
                                    <td>#<?= $r['id'] ?></td>
                                    <td>
                                        <?= htmlspecialchars($r['user_name']) ?><br>
                                        <small style="color:#999;"><?= $r['phone'] ?></small>
                                    </td>
                                    <td><?= htmlspecialchars($r['saree_name']) ?></td>
                                    <td>
                                        <?= date('d M Y', strtotime($r['rental_to'])) ?>
                                        <?php if ($isOverdue): ?>
                                            <span style="color:#C62828; font-weight:bold;"> (Overdue!)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="deposit-return">₹<?= number_format($r['deposit_amount']) ?></td>
                                    <td>
                                        <form method="POST" class="return-form">
                                            <?php csrfField(); ?>
                                            <input type="hidden" name="rental_id" value="<?= $r['id'] ?>">
                                            <input type="number" name="damage_charges" placeholder="Damage charges (₹)" value="0" style="width:120px;">
                                            <textarea name="notes" placeholder="Notes" rows="1" style="width:150px;"></textarea>
                                            <button type="submit" name="process_return" class="btn-return">✅ Return</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Returns -->
        <div class="admin-card" style="margin-top: 30px;">
            <h2 style="margin-bottom: 20px;">✅ Recent Returns</h2>
            
            <?php if (empty($recentReturns)): ?>
                <p style="padding: 20px; text-align: center; color: #999;">No returns processed yet.</p>
            <?php else: ?>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Saree</th>
                                <th>Returned On</th>
                                <th>Damage Charges</th>
                                <th>Deposit Refund</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentReturns as $r):
                                $refund = $r['deposit_amount'] - ($r['damage_charges'] ?? 0);
                            ?>
                                <tr>
                                    <td>#<?= $r['id'] ?></td>
                                    <td><?= htmlspecialchars($r['user_name']) ?></td>
                                    <td><?= htmlspecialchars($r['saree_name']) ?></td>
                                    <td class="return-date"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                    <td>₹<?= number_format($r['damage_charges'] ?? 0) ?></td>
                                    <td class="deposit-return">₹<?= number_format($refund) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

</body>
</html>