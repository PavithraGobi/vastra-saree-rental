<?php
/**
 * Booking Receipt Page
 * Displays booking details and receipt for the user
 */

require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

// ─── GET BOOKING DETAILS ───
$rental_id = (int)($_GET['id'] ?? 0);
if (!$rental_id) {
    header('Location: ' . url('my-rentals.php'));
    exit;
}

// 'rentals' is the single orders table used across the whole app
// FIX: Added s.price_per_day to the SELECT query
$stmt = $pdo->prepare("
    SELECT 
        b.*, 
        s.name as saree_name, 
        s.image,
        s.fabric, 
        s.occasion,
        s.price_per_day,
        u.name as user_name, 
        u.email,
        u.phone
    FROM rentals b
    JOIN sarees s ON b.saree_id = s.id
    JOIN users u ON b.user_id = u.id
    WHERE b.id = ? AND b.user_id = ?
");
$stmt->execute([$rental_id, $_SESSION['user_id']]);
$rental = $stmt->fetch();

if (!$rental) {
    header('Location: ' . url('my-rentals.php'));
    exit;
}

// ─── STATUS MAP ───
$statusMap = [
    'pending'          => ['label' => 'Pending Approval',  'color' => '#D97706', 'bg' => '#FEF3C7', 'icon' => '⏳'],
    'confirmed'        => ['label' => 'Confirmed',          'color' => '#059669', 'bg' => '#D1FAE5', 'icon' => '✅'],
    'approved'         => ['label' => 'Confirmed',          'color' => '#059669', 'bg' => '#D1FAE5', 'icon' => '✅'],
    'active'           => ['label' => 'Active Rental',      'color' => '#2563EB', 'bg' => '#DBEAFE', 'icon' => '🚚'],
    'return_requested' => ['label' => 'Return Requested',   'color' => '#DC2626', 'bg' => '#FEE2E2', 'icon' => '🔄'],
    'completed'        => ['label' => 'Completed',          'color' => '#059669', 'bg' => '#D1FAE5', 'icon' => '🏁'],
    'cancelled'        => ['label' => 'Cancelled',          'color' => '#DC2626', 'bg' => '#FEE2E2', 'icon' => '❌'],
];
$st = $statusMap[$rental['status'] ?? 'pending'] ?? ['label' => ucfirst($rental['status'] ?? 'Pending'), 'color' => '#6B7280', 'bg' => '#F9FAFB', 'icon' => '📋'];

// ─── FORMAT DATA ───
$protocol   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$siteUrl    = $protocol . '://' . $_SERVER['HTTP_HOST'] . '/vastra';
$receiptUrl = $siteUrl . '/receipt.php?id=' . $rental['id'];
$qr_url     = 'https://api.qrserver.com/v1/create-qr-code/?data=' . urlencode($receiptUrl) . '&size=140x140&margin=8&color=3E1F1F&bgcolor=FFFFFF';

$orderNo    = 'VTR-' . str_pad($rental['id'], 5, '0', STR_PAD_LEFT);
$bookedOn   = date('d M Y', strtotime($rental['created_at'] ?? date('Y-m-d')));
$fromDate   = date('d M Y', strtotime($rental['rental_from'] ?? date('Y-m-d')));
$toDate     = date('d M Y', strtotime($rental['rental_to'] ?? date('Y-m-d', strtotime('+3 days'))));

// FIX: Calculate subtotal properly with fallback
$hasCoupon  = !empty($rental['discount_amount']) && (float)($rental['discount_amount'] ?? 0) > 0;

// Try to get rental_amount from database, or calculate it
if (!empty($rental['rental_amount']) && (float)$rental['rental_amount'] > 0) {
    $subtotal = (float)$rental['rental_amount'];
} elseif (!empty($rental['price_per_day']) && !empty($rental['total_days'])) {
    $subtotal = (float)$rental['price_per_day'] * (int)$rental['total_days'];
} else {
    $subtotal = 0;
}

$deposit    = (float)($rental['deposit_amount'] ?? 0);
$discount   = (float)($rental['discount_amount'] ?? 0);
$totalPaid  = (float)($rental['total_amount'] ?? $subtotal);

// Image
$img = $rental['image'] ?? '';
$src = str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img;

$whatsappMsg = rawurlencode("✨ VASTRA Booking Confirmation ✨\n\nOrder: {$orderNo}\nSaree: {$rental['saree_name']}\nDates: {$fromDate} → {$toDate}\nTotal: ₹" . number_format($totalPaid) . "\n\nView Receipt: {$receiptUrl}");
$whatsappUrl = 'https://api.whatsapp.com/send?phone=919876543210&text=' . $whatsappMsg;

// ─── SAFE ACCESS HELPER ───
function safe($value, $default = '') {
    return htmlspecialchars($value ?? $default, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
    <title>Receipt <?= $orderNo ?> — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        /* ─── BASE ─── */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            background: #F2EDE6; 
            font-family: 'DM Sans', sans-serif;
            min-height: 100vh;
        }

        /* ─── RECEIPT CONTAINER ─── */
        .receipt-page {
            max-width: 720px;
            margin: 0 auto;
            padding: 24px 16px 48px;
        }

        /* ─── TOP NAV ─── */
        .receipt-nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding: 0 4px;
        }
        .receipt-nav .back-link {
            font-size: 13px;
            color: #7A5C4A;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 500;
            transition: color 0.2s;
        }
        .receipt-nav .back-link:hover { color: #6B1F2A; }
        .receipt-nav .back-link svg {
            width: 16px;
            height: 16px;
        }
        .receipt-nav .order-chip {
            font-size: 12px;
            font-weight: 700;
            color: #6B1F2A;
            background: #FFFFFF;
            border: 1px solid #E8D5C0;
            padding: 5px 14px;
            border-radius: 50px;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 8px rgba(107,31,42,0.06);
        }

        /* ─── RECEIPT DOCUMENT ─── */
        .receipt-doc {
            background: #FFFFFF;
            border-radius: 20px;
            box-shadow: 0 8px 40px rgba(62,31,31,0.08), 0 0 0 1px rgba(62,31,31,0.04);
            overflow: hidden;
            transition: transform 0.2s ease;
        }
        .receipt-doc:hover {
            transform: translateY(-2px);
        }

        /* ─── HEADER ─── */
        .doc-header {
            background: linear-gradient(135deg, #1A0A0E 0%, #3E1F1F 50%, #2A1212 100%);
            padding: 32px 32px 28px;
            position: relative;
            overflow: hidden;
        }
        .doc-header::before {
            content: '';
            position: absolute;
            top: -60%;
            right: -20%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(201,168,76,0.06) 0%, transparent 70%);
            border-radius: 50%;
        }
        .doc-header-inner {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            position: relative;
            z-index: 1;
        }
        .doc-brand {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .doc-brand-name {
            font-family: 'Playfair Display', serif;
            font-size: 28px;
            color: #C9A84C;
            letter-spacing: 4px;
            font-weight: 700;
            line-height: 1;
        }
        .doc-brand-tag {
            font-size: 10px;
            color: rgba(255,255,255,0.3);
            letter-spacing: 4px;
            text-transform: uppercase;
            font-weight: 500;
        }
        .doc-title-block { 
            text-align: right; 
        }
        .doc-title {
            font-size: 10px;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.35);
            font-weight: 600;
        }
        .doc-order-num {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            color: #FFFFFF;
            font-weight: 600;
            letter-spacing: 1px;
        }
        .doc-date {
            font-size: 11px;
            color: rgba(255,255,255,0.35);
            margin-top: 2px;
        }

        /* ─── STATUS STRIP ─── */
        .doc-status-strip {
            padding: 10px 32px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid #F0EBE3;
        }
        .doc-status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            flex-shrink: 0;
            animation: pulse-status 2s infinite;
        }
        @keyframes pulse-status {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.6; transform: scale(0.9); }
        }
        .status-icon {
            font-size: 16px;
        }

        /* ─── BODY ─── */
        .doc-body { 
            padding: 32px 32px 28px; 
        }

        /* ─── Saree Preview ─── */
        .saree-preview {
            display: flex;
            gap: 20px;
            padding-bottom: 28px;
            border-bottom: 1px solid #F0EBE3;
            margin-bottom: 28px;
        }
        .saree-preview-img {
            width: 80px;
            height: 100px;
            border-radius: 12px;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid #EDE8E2;
            background: #F7F5F2;
        }
        .saree-preview-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .saree-preview-name {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 600;
            color: #1A1A1A;
            line-height: 1.2;
        }
        .saree-preview-meta {
            font-size: 13px;
            color: #8A7A6A;
            margin-top: 2px;
        }
        .saree-preview-meta span {
            margin-right: 8px;
        }
        .saree-preview-days {
            display: inline-block;
            margin-top: 6px;
            padding: 2px 12px;
            background: #F0EBE4;
            border-radius: 50px;
            font-size: 11px;
            font-weight: 600;
            color: #5A4A3A;
        }

        /* ─── PARTIES ─── */
        .doc-parties {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            padding-bottom: 28px;
            border-bottom: 1px solid #F0EBE3;
            margin-bottom: 28px;
        }
        .party-label {
            font-size: 10px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #B0947A;
            font-weight: 600;
        }
        .party-name {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            color: #1A1A1A;
            margin-top: 4px;
            font-weight: 600;
        }
        .party-sub {
            font-size: 13px;
            color: #8A7060;
            line-height: 1.6;
            margin-top: 2px;
        }
        .party-sub .phone {
            color: #6B1F2A;
            font-weight: 500;
        }

        /* ─── ITEMS ─── */
        .items-section {
            margin-bottom: 24px;
        }
        .items-section-title {
            font-size: 11px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #B0947A;
            font-weight: 600;
            margin-bottom: 16px;
        }
        .item-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #F5F0EA;
        }
        .item-row:last-child {
            border-bottom: none;
        }
        .item-row .item-details {
            flex: 1;
        }
        .item-row .item-name {
            font-weight: 600;
            font-size: 15px;
            color: #1A1A1A;
        }
        .item-row .item-sub {
            font-size: 12px;
            color: #8A7A6A;
            margin-top: 2px;
        }
        .item-row .item-amount {
            font-weight: 700;
            font-size: 15px;
            color: #1A1A1A;
            text-align: right;
            padding-left: 16px;
            flex-shrink: 0;
        }
        .item-row.deposit-row .item-name {
            font-weight: 500;
            color: #4A3A2A;
        }
        .item-row.deposit-row .item-amount {
            color: #059669;
        }

        /* ─── TOTALS ─── */
        .totals-section {
            background: #FAF8F5;
            border-radius: 16px;
            padding: 20px 24px;
            margin-top: 4px;
        }
        .totals-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 14px;
            color: #5A4A3A;
        }
        .totals-row.discount {
            color: #059669;
        }
        .totals-row.discount .amount::before {
            content: '− ';
        }
        .totals-divider {
            border: none;
            border-top: 1px dashed #DDD3C8;
            margin: 8px 0;
        }
        .totals-grand {
            display: flex;
            justify-content: space-between;
            padding: 8px 0 0;
            font-size: 18px;
            font-weight: 700;
            color: #1A1A1A;
        }
        .totals-grand .amount {
            color: #6B1F2A;
        }
        .deposit-note {
            margin-top: 10px;
            font-size: 12px;
            color: #059669;
            text-align: center;
            padding: 8px 12px;
            background: #ECFDF5;
            border-radius: 8px;
            font-weight: 500;
        }

        /* ─── FOOTER ─── */
        .doc-footer-band {
            background: #FAF6F1;
            border-top: 1px solid #EDE5DB;
            padding: 24px 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
        }
        .footer-notes {
            flex: 1;
        }
        .footer-notes p {
            font-size: 12px;
            color: #8A7A6A;
            line-height: 1.7;
            margin-bottom: 2px;
        }
        .footer-notes strong {
            color: #6B1F2A;
        }
        .footer-contact {
            font-size: 11px;
            color: #B0947A;
            margin-top: 8px;
            line-height: 1.8;
        }
        .footer-contact a {
            color: #6B1F2A;
            text-decoration: none;
        }
        .footer-contact a:hover {
            text-decoration: underline;
        }
        .footer-qr {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 4px;
            flex-shrink: 0;
        }
        .footer-qr img {
            width: 64px;
            height: 64px;
            border-radius: 8px;
            border: 1px solid #EDE8E2;
            background: #FFFFFF;
        }
        .footer-qr-label {
            font-size: 9px;
            color: #B0947A;
            letter-spacing: 1px;
            text-transform: uppercase;
            font-weight: 600;
        }

        /* ─── ACTION BAR ─── */
        .action-bar {
            display: flex;
            gap: 12px;
            margin-top: 24px;
            flex-wrap: wrap;
        }
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 14px 24px;
            border-radius: 12px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            flex: 1;
            min-width: 140px;
        }
        .action-btn-primary {
            background: #3E1F1F;
            color: #C9A84C;
        }
        .action-btn-primary:hover {
            background: #2A1212;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(62,31,31,0.2);
        }
        .action-btn-primary svg {
            stroke: #C9A84C;
        }
        .action-btn-ghost {
            background: transparent;
            color: #6B1F2A;
            border: 2px solid #D5C4B0;
        }
        .action-btn-ghost:hover {
            background: #6B1F2A;
            color: #FFFFFF;
            border-color: #6B1F2A;
            transform: translateY(-2px);
        }
        .action-btn-ghost svg {
            fill: currentColor;
        }
        .action-btn-gold {
            background: #C9A84C;
            color: #1A1A1A;
        }
        .action-btn-gold:hover {
            background: #B8973A;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(201,168,76,0.3);
        }
        .action-link {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 13px;
            color: #8A7A6A;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
            padding: 0 8px;
        }
        .action-link:hover {
            color: #6B1F2A;
        }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 640px) {
            .receipt-page {
                padding: 16px 12px 32px;
            }
            
            .receipt-nav {
                margin-bottom: 16px;
            }
            .receipt-nav .back-link {
                font-size: 12px;
            }
            .receipt-nav .order-chip {
                font-size: 10px;
                padding: 4px 12px;
            }
            
            .doc-header {
                padding: 24px 20px 20px;
            }
            .doc-header-inner {
                flex-direction: column;
                gap: 12px;
            }
            .doc-brand-name {
                font-size: 24px;
                letter-spacing: 3px;
            }
            .doc-title-block {
                text-align: left;
                width: 100%;
            }
            .doc-order-num {
                font-size: 20px;
            }
            
            .doc-status-strip {
                padding: 8px 20px;
                font-size: 10px;
                gap: 8px;
            }
            .doc-status-dot {
                width: 6px;
                height: 6px;
            }
            .status-icon {
                font-size: 14px;
            }
            
            .doc-body {
                padding: 20px 20px 24px;
            }
            
            .saree-preview {
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding-bottom: 20px;
                gap: 12px;
            }
            .saree-preview-img {
                width: 100px;
                height: 130px;
            }
            .saree-preview-name {
                font-size: 17px;
            }
            .saree-preview-meta {
                font-size: 12px;
            }
            
            .doc-parties {
                grid-template-columns: 1fr;
                gap: 16px;
                padding-bottom: 20px;
            }
            .party-name {
                font-size: 15px;
            }
            .party-sub {
                font-size: 12px;
            }
            
            .items-section-title {
                font-size: 10px;
            }
            .item-row .item-name {
                font-size: 14px;
            }
            .item-row .item-amount {
                font-size: 14px;
            }
            
            .totals-section {
                padding: 16px 18px;
            }
            .totals-row {
                font-size: 13px;
            }
            .totals-grand {
                font-size: 17px;
            }
            
            .doc-footer-band {
                flex-direction: column-reverse;
                padding: 20px;
                gap: 16px;
                text-align: center;
            }
            .footer-notes p {
                font-size: 11px;
            }
            .footer-contact {
                font-size: 10px;
            }
            .footer-qr {
                flex-direction: row;
                gap: 12px;
            }
            .footer-qr img {
                width: 56px;
                height: 56px;
            }
            
            .action-bar {
                flex-direction: column;
                gap: 10px;
            }
            .action-btn {
                width: 100%;
                padding: 12px 20px;
                font-size: 12px;
                min-width: unset;
            }
            .action-link {
                justify-content: center;
                padding: 8px;
                font-size: 12px;
            }
            
            .deposit-note {
                font-size: 11px;
                padding: 6px 12px;
            }
        }

        @media (max-width: 380px) {
            .receipt-page {
                padding: 12px 8px 24px;
            }
            .doc-header {
                padding: 20px 16px 16px;
            }
            .doc-brand-name {
                font-size: 20px;
            }
            .doc-order-num {
                font-size: 17px;
            }
            .doc-body {
                padding: 16px 16px 20px;
            }
            .saree-preview-img {
                width: 80px;
                height: 100px;
            }
            .saree-preview-name {
                font-size: 15px;
            }
            .totals-section {
                padding: 14px 14px;
            }
            .totals-grand {
                font-size: 15px;
            }
            .doc-footer-band {
                padding: 16px;
            }
        }

        /* ─── PRINT ─── */
        @media print {
            body { 
                background: #fff; 
                padding: 0;
            }
            .receipt-nav,
            .action-bar,
            .navbar, 
            .site-footer, 
            #toast,
            .action-link { 
                display: none !important; 
            }
            .receipt-page {
                padding: 0;
                max-width: 100%;
            }
            .receipt-doc {
                box-shadow: none;
                border: 1px solid #E8E2DA;
                border-radius: 0;
            }
            .receipt-doc:hover {
                transform: none;
            }
            .doc-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .doc-status-strip {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .totals-section {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .doc-footer-band {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .deposit-note {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .footer-qr img {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .saree-preview-img {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="receipt-page">

    <!-- ─── TOP NAV ─── -->
    <div class="receipt-nav">
        <a href="<?= url("my-rentals.php") ?>" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 12H5M12 5l-7 7 7 7"/>
            </svg>
            My Rentals
        </a>
        <span class="order-chip"><?= $orderNo ?></span>
    </div>

    <!-- ─── RECEIPT ─── -->
    <div class="receipt-doc" id="receiptDoc">

        <!-- ─── HEADER ─── -->
        <div class="doc-header">
            <div class="doc-header-inner">
                <div class="doc-brand">
                    <div class="doc-brand-name">VASTRA<sup style="font-size:0.45em; vertical-align:super;">™</sup></div>
                    <div class="doc-brand-tag">Rent the Tradition</div>
                </div>
                <div class="doc-title-block">
                    <div class="doc-title">Booking Receipt</div>
                    <div class="doc-order-num"><?= $orderNo ?></div>
                    <div class="doc-date">Issued <?= $bookedOn ?></div>
                </div>
            </div>
        </div>

        <!-- ─── STATUS ─── -->
        <div class="doc-status-strip" style="background:<?= safe($st['bg']) ?>; color:<?= safe($st['color']) ?>;">
            <span class="doc-status-dot" style="background:<?= safe($st['color']) ?>;"></span>
            <span class="status-icon"><?= $st['icon'] ?></span>
            <?= safe($st['label']) ?>
        </div>

        <!-- ─── BODY ─── -->
        <div class="doc-body">

            <!-- Saree Preview -->
            <div class="saree-preview">
                <img src="<?= safe($src) ?>" 
                     alt="<?= safe($rental['saree_name']) ?>" 
                     class="saree-preview-img"
                     loading="lazy"
                     onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=200'">
                <div class="saree-preview-info">
                    <div class="saree-preview-name"><?= safe($rental['saree_name']) ?></div>
                    <div class="saree-preview-meta">
                        <span><?= safe($rental['fabric']) ?></span>
                        <span>•</span>
                        <span><?= safe($rental['occasion']) ?></span>
                    </div>
                    <span class="saree-preview-days">
                        <?= $rental['total_days'] ?? 0 ?> day<?= ($rental['total_days'] ?? 0) > 1 ? 's' : '' ?> rental
                    </span>
                </div>
            </div>

            <!-- Parties -->
            <div class="doc-parties">
                <div>
                    <div class="party-label">Rented By</div>
                    <div class="party-name"><?= safe($rental['user_name']) ?></div>
                    <div class="party-sub">
                        <?= safe($rental['email']) ?><br>
                        <span class="phone">📱 <?= safe($rental['phone'] ?? 'N/A') ?></span>
                    </div>
                </div>
                <div>
                    <div class="party-label">Provided By</div>
                    <div class="party-name">VASTRA™</div>
                    <div class="party-sub">
                        support@vastra.com<br>
                        Chennai, India
                    </div>
                </div>
            </div>

            <!-- Items -->
            <div class="items-section">
                <div class="items-section-title">Order Summary</div>
                
                <div class="item-row">
                    <div class="item-details">
                        <div class="item-name">Saree Rental</div>
                        <div class="item-sub">
                            <?= $fromDate ?> → <?= $toDate ?>
                            <span style="margin-left:8px;">•</span>
                            <span style="margin-left:8px;"><?= safe(ucfirst($rental['payment_method'] ?? 'COD')) ?></span>
                        </div>
                    </div>
                    <div class="item-amount">₹<?= number_format($subtotal) ?></div>
                </div>
                
                <div class="item-row deposit-row">
                    <div class="item-details">
                        <div class="item-name">Security Deposit</div>
                        <div class="item-sub">Refundable on return</div>
                    </div>
                    <div class="item-amount">₹<?= number_format($deposit) ?></div>
                </div>
            </div>

            <!-- Totals -->
            <div class="totals-section">
                <div class="totals-row">
                    <span>Subtotal</span>
                    <span>₹<?= number_format($subtotal + $deposit) ?></span>
                </div>
                <?php if ($hasCoupon): ?>
                <div class="totals-row discount">
                    <span>Coupon Discount</span>
                    <span class="amount">₹<?= number_format($discount) ?></span>
                </div>
                <?php endif; ?>
                <hr class="totals-divider">
                <div class="totals-grand">
                    <span>Total Paid</span>
                    <span class="amount">₹<?= number_format($totalPaid) ?></span>
                </div>
                <div class="deposit-note">
                    💰 ₹<?= number_format($deposit) ?> deposit refundable upon successful return
                </div>
            </div>

        </div>

        <!-- ─── FOOTER ─── -->
        <div class="doc-footer-band">
            <div class="footer-notes">
                <p><strong>Return Policy:</strong> Please return the saree by <?= $toDate ?>. Late returns may incur additional charges.</p>
                <p>✨ Sarees are dry-cleaned &amp; inspected before dispatch. Please handle with care.</p>
                <div class="footer-contact">
                    📧 <a href="mailto:support@vastra.com">support@vastra.com</a> &nbsp;·&nbsp; 📱 +91 98765 43210 &nbsp;·&nbsp; 🌐 vastra.com
                </div>
            </div>
            <div class="footer-qr">
                <img src="<?= $qr_url ?>" alt="QR Code for this booking" loading="lazy">
                <span class="footer-qr-label">Verify</span>
            </div>
        </div>

    </div>

    <!-- ─── ACTIONS ─── -->
    <div class="action-bar">
        <button type="button" onclick="window.print()" class="action-btn action-btn-primary">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"/>
                <path d="M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2"/>
                <rect x="6" y="14" width="12" height="8"/>
            </svg>
            Print / PDF
        </button>
        <a href="<?= safe($whatsappUrl) ?>" target="_blank" rel="noopener" class="action-btn action-btn-ghost">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347"/>
            </svg>
            WhatsApp
        </a>
        <a href="<?= url('order-tracking.php?id=' . ($rental['id'])) ?>" class="action-link">
            Track Order →
        </a>
    </div>

</div>

<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>

<!-- ─── PRINT HANDLING ─── -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Smooth print handling
    const printBtn = document.querySelector('.action-btn-primary');
    if (printBtn) {
        printBtn.addEventListener('click', function(e) {
            // Ensure images are loaded before printing
            const images = document.querySelectorAll('img');
            let loaded = 0;
            const total = images.length;
            
            if (total === 0) {
                window.print();
                return;
            }
            
            images.forEach(img => {
                if (img.complete) {
                    loaded++;
                    if (loaded === total) window.print();
                } else {
                    img.addEventListener('load', function() {
                        loaded++;
                        if (loaded === total) window.print();
                    });
                    img.addEventListener('error', function() {
                        loaded++;
                        if (loaded === total) window.print();
                    });
                }
            });
        });
    }
});
</script>
</body>
</html>