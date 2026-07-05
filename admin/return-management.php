<?php
require_once '../config/db.php';
require_once '../config/app.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();
$admin_active = 'returns';

// Process return
if (isset($_POST['process_return'])) {
    csrfVerify(); // CSRF protection for POST
    
    $rental_id      = (int)$_POST['rental_id'];
    $damage_charges = max(0, (int)($_POST['damage_charges'] ?? 0));
    $notes          = trim($_POST['notes'] ?? '');

    // Fetch deposit to cap damage charges and confirm rental exists.
    $chk = $pdo->prepare("SELECT deposit_amount FROM rentals WHERE id = ? AND status IN ('active','approved','return_requested')");
    $chk->execute([$rental_id]);
    $chkRow = $chk->fetch();
    if (!$chkRow) {
        header('Location: return-management.php?error=not_found');
        exit;
    }
    // Damage charges cannot exceed the held deposit
    $damage_charges = min($damage_charges, (int)$chkRow['deposit_amount']);
    
    // 'rentals' is a read-only view — writes go to the real 'bookings' table.
    $stmt = $pdo->prepare("
        UPDATE bookings 
        SET status = 'completed', 
            damage_charges = ?,
            return_notes = ?
        WHERE id = ? AND status IN ('active','approved','return_requested')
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

// Get recent returns (completed rentals)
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
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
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

        .admin-header .stats-badge {
            display: flex;
            gap: 16px;
        }
        .admin-header .stats-badge span {
            background: #FFFFFF;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 500;
            color: #4A3728;
            border: 1px solid #E8DDD2;
        }
        .admin-header .stats-badge .count {
            color: #6B1F2A;
            font-weight: 700;
        }

        /* ─── CARDS ─── */
        .admin-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(44,24,16,0.04);
            margin-bottom: 28px;
        }

        .admin-card-header {
            padding: 20px 24px;
            border-bottom: 1px solid #E8DDD2;
            background: #FAF6F0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .admin-card-header h2 {
            font-size: 16px;
            font-weight: 600;
            color: #2C1810;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .admin-card-header .badge-count {
            background: #6B1F2A;
            color: #FFFFFF;
            padding: 2px 10px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
        }

        .admin-card-body {
            padding: 0;
            overflow-x: auto;
        }

        /* ─── TABLE ─── */
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .admin-table thead {
            background: #FAF6F0;
        }

        .admin-table thead th {
            padding: 14px 16px;
            text-align: left;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #8A7A6A;
            font-weight: 600;
            border-bottom: 1px solid #E8DDD2;
        }

        .admin-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #F0EBE4;
            color: #2C1810;
            vertical-align: middle;
        }

        .admin-table tbody tr:last-child td {
            border-bottom: none;
        }

        .admin-table tbody tr:hover {
            background: #FAF6F0;
        }

        .admin-table tbody tr.overdue {
            background: #FFFBEB;
        }
        .admin-table tbody tr.overdue:hover {
            background: #FFF8E1;
        }

        /* ─── RETURN FORM ─── */
        .return-form {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .return-form input,
        .return-form textarea {
            padding: 6px 10px;
            border: 1.5px solid #E8DDD2;
            border-radius: 6px;
            font-size: 12px;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.2s ease;
            background: #FFFFFF;
            color: #2C1810;
        }

        .return-form input:focus,
        .return-form textarea:focus {
            outline: none;
            border-color: #C9A84C;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.12);
        }

        .return-form input {
            width: 110px;
        }

        .return-form textarea {
            width: 140px;
            resize: vertical;
            min-height: 34px;
        }

        .btn-return {
            background: #2E7D32;
            color: #FFFFFF;
            padding: 6px 16px;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            font-family: 'DM Sans', sans-serif;
            white-space: nowrap;
        }

        .btn-return:hover {
            background: #1B5E20;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(46,125,50,0.2);
        }

        /* ─── STATUS BADGES ─── */
        .status-badge {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
        }

        .status-active {
            background: #E8F5E9;
            color: #2E7D32;
        }

        .status-overdue {
            background: #FFEBEE;
            color: #C62828;
        }

        .status-returned {
            background: #E3F2FD;
            color: #1565C0;
        }

        .deposit-amount {
            color: #2E7D32;
            font-weight: 600;
        }

        .deposit-refund {
            color: #2E7D32;
            font-weight: 700;
        }

        .damage-charge {
            color: #C62828;
        }

        .customer-name {
            font-weight: 500;
            color: #2C1810;
        }

        .customer-phone {
            font-size: 11px;
            color: #8A7A6A;
            display: block;
        }

        .saree-name {
            font-weight: 500;
            color: #2C1810;
        }

        .return-date {
            font-size: 12px;
            color: #8A7A6A;
        }

        .empty-state {
            padding: 40px 20px;
            text-align: center;
            color: #B8A99A;
            font-size: 14px;
        }

        .empty-state .icon {
            font-size: 40px;
            display: block;
            margin-bottom: 12px;
        }

        /* ─── ALERTS ─── */
        .alert-success {
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 13px;
            border: 1px solid #C6F6D5;
            background: #E8F5E9;
            color: #166534;
        }

        .alert-error {
            padding: 14px 20px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 13px;
            border: 1px solid #FECACA;
            background: #FDE8E8;
            color: #B91C1C;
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
            .admin-header h1 {
                font-size: 22px;
            }
        }

        @media (max-width: 768px) {
            .admin-content {
                padding: 16px;
            }
            .admin-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }
            .admin-header h1 {
                font-size: 20px;
            }
            .admin-header .stats-badge {
                flex-wrap: wrap;
            }
            .admin-header .stats-badge span {
                font-size: 11px;
                padding: 4px 12px;
            }
            .admin-card-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
                padding: 16px 18px;
            }
            .admin-card-header h2 {
                font-size: 15px;
            }
            .admin-table thead th,
            .admin-table tbody td {
                padding: 10px 12px;
                font-size: 12px;
            }
            .return-form {
                flex-direction: column;
                align-items: stretch;
                gap: 6px;
            }
            .return-form input,
            .return-form textarea {
                width: 100%;
                font-size: 12px;
            }
            .return-form textarea {
                width: 100%;
            }
            .btn-return {
                width: 100%;
                text-align: center;
                padding: 8px;
            }
        }

        @media (max-width: 480px) {
            .admin-content {
                padding: 12px;
            }
            .admin-header h1 {
                font-size: 18px;
            }
            .admin-table thead th,
            .admin-table tbody td {
                padding: 8px 10px;
                font-size: 11px;
            }
            .admin-table {
                font-size: 11px;
            }
            .admin-card-header {
                padding: 12px 14px;
            }
            .admin-card-header h2 {
                font-size: 14px;
            }
            .customer-phone {
                font-size: 10px;
            }
            .status-badge {
                font-size: 10px;
                padding: 2px 8px;
            }
            .empty-state .icon {
                font-size: 32px;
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

        <div class="admin-header">
            <h1>🔄 Return Management <small>· Process customer returns</small></h1>
            <div class="stats-badge">
                <span>📦 Active: <span class="count"><?= count($activeRentals) ?></span></span>
                <span>✅ Completed: <span class="count"><?= count($recentReturns) ?></span></span>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success">✅ Return processed successfully!</div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'not_found'): ?>
            <div class="alert-error">❌ Rental not found or already completed.</div>
        <?php endif; ?>

        <!-- ─── ACTIVE RENTALS ─── -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2>
                    📦 Active Rentals
                    <span class="badge-count"><?= count($activeRentals) ?></span>
                </h2>
                <span style="font-size:12px; color:#8A7A6A;">Ready for return processing</span>
            </div>
            <div class="admin-card-body">
                <?php if (empty($activeRentals)): ?>
                    <div class="empty-state">
                        <span class="icon">✅</span>
                        No active rentals at the moment.<br>
                        <span style="font-size:12px; color:#B8A99A;">All rentals have been processed or completed.</span>
                    </div>
                <?php else: ?>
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
                                    <td><strong>#<?= $r['id'] ?></strong></td>
                                    <td>
                                        <div class="customer-name"><?= htmlspecialchars($r['user_name']) ?></div>
                                        <span class="customer-phone">📱 <?= $r['phone'] ?></span>
                                    </td>
                                    <td class="saree-name"><?= htmlspecialchars($r['saree_name']) ?></td>
                                    <td>
                                        <?= date('d M Y', strtotime($r['rental_to'])) ?>
                                        <?php if ($isOverdue): ?>
                                            <span class="status-badge status-overdue">Overdue!</span>
                                        <?php else: ?>
                                            <span class="status-badge status-active">Active</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="deposit-amount">₹<?= number_format($r['deposit_amount']) ?></td>
                                    <td>
                                        <form method="POST" class="return-form">
                                            <?php csrfField(); ?>
                                            <input type="hidden" name="rental_id" value="<?= $r['id'] ?>">
                                            <input type="number" name="damage_charges" placeholder="Damage ₹" value="0" min="0">
                                            <textarea name="notes" placeholder="Notes" rows="1"></textarea>
                                            <button type="submit" name="process_return" class="btn-return">✅ Return</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <!-- ─── RECENT RETURNS ─── -->
        <div class="admin-card">
            <div class="admin-card-header">
                <h2>
                    ✅ Recent Returns
                    <span class="badge-count"><?= count($recentReturns) ?></span>
                </h2>
                <span style="font-size:12px; color:#8A7A6A;">Last 10 completed returns</span>
            </div>
            <div class="admin-card-body">
                <?php if (empty($recentReturns)): ?>
                    <div class="empty-state">
                        <span class="icon">📋</span>
                        No returns processed yet.<br>
                        <span style="font-size:12px; color:#B8A99A;">Returns will appear here once processed.</span>
                    </div>
                <?php else: ?>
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
                                    <td><strong>#<?= $r['id'] ?></strong></td>
                                    <td>
                                        <div class="customer-name"><?= htmlspecialchars($r['user_name']) ?></div>
                                    </td>
                                    <td class="saree-name"><?= htmlspecialchars($r['saree_name']) ?></td>
                                    <td class="return-date"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
                                    <td class="damage-charge">₹<?= number_format($r['damage_charges'] ?? 0) ?></td>
                                    <td class="deposit-refund">₹<?= number_format($refund) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

    </main>
</div>

</body>
</html>