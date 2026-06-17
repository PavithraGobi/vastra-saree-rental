<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$rental_id = (int)($_GET['id'] ?? 0);

if (!$rental_id) {
    header('Location: /vastra/my-rentals.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT r.*, s.name as saree_name, s.fabric, s.occasion, u.name as user_name, u.email
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    JOIN users u ON r.user_id = u.id
    WHERE r.id = ? AND r.user_id = ?
");
$stmt->execute([$rental_id, $_SESSION['user_id']]);
$rental = $stmt->fetch();

if (!$rental) {
    header('Location: /vastra/my-rentals.php');
    exit;
}

// Dynamic status badge
function getStatusBadge($status) {
    switch($status) {
        case 'pending':
            return ['text' => '⏳ Pending Approval', 'class' => '#E67E22', 'bg' => '#FFF3E0'];
        case 'confirmed':
        case 'approved':
            return ['text' => '✅ Booking Confirmed', 'class' => '#2E7D32', 'bg' => '#E8F5E9'];
        case 'active':
            return ['text' => '📦 Active Rental', 'class' => '#1565C0', 'bg' => '#E3F2FD'];
        case 'return_requested':
            return ['text' => '🔄 Return Requested', 'class' => '#F57C00', 'bg' => '#FFF8E1'];
        case 'completed':
            return ['text' => '✅ Completed', 'class' => '#2E7D32', 'bg' => '#E8F5E9'];
        case 'cancelled':
            return ['text' => '❌ Cancelled', 'class' => '#C62828', 'bg' => '#FFEBEE'];
        default:
            return ['text' => ucfirst($status), 'class' => '#666', 'bg' => '#F5F5F5'];
    }
}

$statusInfo = getStatusBadge($rental['status']);

$qr_data = "VASTRA-BOOKING-{$rental['id']}-{$rental['user_id']}";
$qr_url = "https://api.qrserver.com/v1/create-qr-code/?data=" . urlencode($qr_data) . "&size=120x120";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #<?= $rental['id'] ?> — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #F5F5F5;
            font-family: 'DM Sans', sans-serif;
        }
        
        .receipt-wrap {
            max-width: 500px;
            margin: 40px auto;
            padding: 0 16px;
        }
        
        .receipt-card {
            background: #FFFFFF;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 24px rgba(0,0,0,0.05);
            border: 1px solid #EAEAEA;
        }
        
        .receipt-header {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            padding: 28px 24px;
            text-align: center;
            color: white;
        }
        .receipt-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 24px;
            font-weight: 500;
            margin-bottom: 4px;
        }
        .receipt-header p {
            font-size: 11px;
            opacity: 0.6;
        }
        .booking-id {
            background: rgba(255,255,255,0.1);
            display: inline-block;
            padding: 6px 16px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: 600;
            margin-top: 12px;
        }
        
        /* Dynamic Status */
        .receipt-status {
            text-align: center;
            padding: 12px;
            font-size: 13px;
            font-weight: 600;
        }
        
        .receipt-body {
            padding: 24px;
        }
        
        .receipt-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #F0F0F0;
            font-size: 13px;
        }
        .receipt-row:last-child {
            border-bottom: none;
        }
        .receipt-label {
            color: #888;
        }
        .receipt-value {
            font-weight: 500;
            color: #333;
        }
        
        .receipt-total {
            background: #F8F8F8;
            border-radius: 12px;
            padding: 16px 20px;
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            font-size: 16px;
            font-weight: 700;
        }
        .receipt-total span:last-child {
            color: #6B1F2A;
        }
        
        .receipt-qr {
            text-align: center;
            padding: 20px 0 0;
            margin-top: 20px;
            border-top: 1px solid #F0F0F0;
        }
        .receipt-qr img {
            width: 100px;
            height: 100px;
            border-radius: 12px;
        }
        .receipt-qr p {
            font-size: 10px;
            color: #999;
            margin-top: 8px;
        }
        
        .receipt-actions {
            display: flex;
            gap: 12px;
            margin-top: 24px;
            flex-wrap: wrap;
        }
        .btn-sm {
            flex: 1;
            padding: 12px;
            border-radius: 40px;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: all 0.2s;
        }
        .btn-primary {
            background: #6B1F2A;
            color: #FFFFFF;
        }
        .btn-primary:hover {
            background: #4A1520;
        }
        .btn-gold {
            background: #C9A84C;
            color: #1A1A1A;
        }
        .btn-gold:hover {
            background: #D4B85C;
        }
        .btn-outline {
            background: transparent;
            border: 1px solid #DDD;
            color: #666;
        }
        .btn-outline:hover {
            border-color: #C9A84C;
            color: #6B1F2A;
        }
        
        .receipt-footer {
            background: #F8F8F8;
            padding: 16px 24px;
            text-align: center;
            font-size: 10px;
            color: #999;
            border-top: 1px solid #EAEAEA;
        }
        
        /* Return reason section */
        .return-reason-box {
            background: #FFF8E1;
            border-left: 3px solid #F57C00;
            padding: 12px;
            margin-top: 16px;
            border-radius: 8px;
            font-size: 12px;
        }
        
        @media print {
            .receipt-actions {
                display: none;
            }
            nav, footer {
                display: none;
            }
            body {
                background: white;
            }
            .receipt-card {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="receipt-wrap">
    <div class="receipt-card">

        <div class="receipt-header">
            <h1>VASTRA™</h1>
            <p>Rent the Tradition</p>
            <div class="booking-id">#<?= str_pad($rental['id'], 4, '0', STR_PAD_LEFT) ?></div>
        </div>

        <div class="receipt-status" style="background: <?= $statusInfo['bg'] ?>; color: <?= $statusInfo['class'] ?>;">
            <?= $statusInfo['text'] ?>
        </div>

        <div class="receipt-body">

            <div class="receipt-row">
                <span class="receipt-label">Customer</span>
                <span class="receipt-value"><?= htmlspecialchars($rental['user_name']) ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Saree</span>
                <span class="receipt-value"><?= htmlspecialchars($rental['saree_name']) ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Fabric / Occasion</span>
                <span class="receipt-value"><?= htmlspecialchars($rental['fabric']) ?> / <?= htmlspecialchars($rental['occasion']) ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Rental Period</span>
                <span class="receipt-value"><?= date('d M Y', strtotime($rental['rental_from'])) ?> → <?= date('d M Y', strtotime($rental['rental_to'])) ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Duration</span>
                <span class="receipt-value"><?= $rental['total_days'] ?> day(s)</span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Payment</span>
                <span class="receipt-value"><?= ucfirst($rental['payment_method']) ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Delivery</span>
                <span class="receipt-value"><?= htmlspecialchars($rental['city']) ?></span>
            </div>

            <div class="receipt-row">
                <span class="receipt-label">Rental Charge</span>
                <span class="receipt-value">₹<?= number_format($rental['rental_amount']) ?></span>
            </div>
            <div class="receipt-row">
                <span class="receipt-label">Refundable Deposit</span>
                <span class="receipt-value">₹<?= number_format($rental['deposit_amount']) ?></span>
            </div>

            <div class="receipt-total">
                <span>Total Paid</span>
                <span>₹<?= number_format($rental['total_amount']) ?></span>
            </div>

            <?php if (!empty($rental['return_reason'])): ?>
            <div class="return-reason-box">
                <strong>Return Reason:</strong><br>
                <?= htmlspecialchars($rental['return_reason']) ?>
            </div>
            <?php endif; ?>

            <div class="receipt-qr">
                <img src="<?= $qr_url ?>" alt="QR Code">
                <p>Scan to verify booking</p>
            </div>

            <div class="receipt-actions">
                <button onclick="window.print()" class="btn-sm btn-primary">🖨️ Print</button>
                <a href="/vastra/my-rentals.php" class="btn-sm btn-outline">← My Rentals</a>
            </div>

        </div>

        <div class="receipt-footer">
            Booked on <?= date('d M Y', strtotime($rental['created_at'])) ?><br>
            support@vastra.com | VASTRA™
        </div>

    </div>
</div>

<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
</body>
</html>