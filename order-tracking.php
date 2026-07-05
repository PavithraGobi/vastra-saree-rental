<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$rentalId = (int)($_GET['id'] ?? $_GET['rental_id'] ?? $_GET['order_id'] ?? 0);
if (!$rentalId) {
    header('Location: ' . url('my-rentals.php'));
    exit;
}

// Fetch rental — must belong to this user unless admin
$query = "
    SELECT r.*, s.name AS saree_name, s.image, s.fabric, s.occasion,
           s.price_per_day, u.name AS user_name, u.phone, u.email
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    JOIN users u ON r.user_id = u.id
    WHERE r.id = ?";
$params = [$rentalId];
if (!isAdmin()) {
    $query .= " AND r.user_id = ?";
    $params[] = $_SESSION['user_id'];
}

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$rental = $stmt->fetch();

if (!$rental) {
    header('Location: ' . url('my-rentals.php'));
    exit;
}

$img = $rental['image'];
$src = str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img;

// Order status configuration
$statusConfig = [
    'pending' => [
        'class' => 'status-pending',
        'label' => 'Pending',
        'icon' => '⏳',
        'color' => '#D97706',
        'bg' => '#FEF3C7'
    ],
    'confirmed' => [
        'class' => 'status-confirmed',
        'label' => 'Confirmed',
        'icon' => '✅',
        'color' => '#059669',
        'bg' => '#D1FAE5'
    ],
    'approved' => [
        'class' => 'status-confirmed',
        'label' => 'Approved',
        'icon' => '✅',
        'color' => '#059669',
        'bg' => '#D1FAE5'
    ],
    'active' => [
        'class' => 'status-active',
        'label' => 'Active',
        'icon' => '🚚',
        'color' => '#2563EB',
        'bg' => '#DBEAFE'
    ],
    'return_requested' => [
        'class' => 'status-return_requested',
        'label' => 'Return Requested',
        'icon' => '🔄',
        'color' => '#DC2626',
        'bg' => '#FEE2E2'
    ],
    'completed' => [
        'class' => 'status-completed',
        'label' => 'Completed',
        'icon' => '🏁',
        'color' => '#059669',
        'bg' => '#D1FAE5'
    ],
    'cancelled' => [
        'class' => 'status-cancelled',
        'label' => 'Cancelled',
        'icon' => '❌',
        'color' => '#DC2626',
        'bg' => '#FEE2E2'
    ],
];

$status = $statusConfig[$rental['status']] ?? $statusConfig['pending'];

// Timeline steps with enhanced details
$timelineSteps = [
    'pending' => [
        'icon' => '📋',
        'title' => 'Order Placed',
        'description' => 'Your order has been received and is awaiting confirmation.',
        'time' => date('d M Y, h:i A', strtotime($rental['created_at']))
    ],
    'confirmed' => [
        'icon' => '✅',
        'title' => 'Order Confirmed',
        'description' => 'Your booking has been confirmed. The saree is reserved for your dates.',
        'time' => date('d M Y, h:i A', strtotime($rental['created_at'] . ' +1 hour'))
    ],
    'active' => [
        'icon' => '🚚',
        'title' => 'In Transit',
        'description' => 'Your saree is on its way! Track your delivery in real-time.',
        'time' => date('d M Y, h:i A', strtotime($rental['created_at'] . ' +2 hours'))
    ],
    'return_requested' => [
        'icon' => '🔄',
        'title' => 'Return Initiated',
        'description' => 'Your return request has been received. Pickup will be scheduled soon.',
        'time' => date('d M Y, h:i A')
    ],
    'completed' => [
        'icon' => '🏁',
        'title' => 'Order Completed',
        'description' => 'Your rental journey is complete. Thank you for choosing VASTRA!',
        'time' => date('d M Y, h:i A', strtotime($rental['rental_to'] . ' +1 day'))
    ],
];

$currentStatus = $rental['status'] === 'approved' ? 'confirmed' : $rental['status'];
$statusKeys = array_keys($timelineSteps);
$currentIdx = array_search($currentStatus, $statusKeys);
if ($currentIdx === false) $currentIdx = 0;

// Calculate progress percentage
$progressPercent = ($currentIdx / (count($statusKeys) - 1)) * 100;

// Order number formatting
$orderNumber = 'VASTRA-' . str_pad($rental['id'], 6, '0', STR_PAD_LEFT);

// Estimated delivery
$estDelivery = date('d M Y', strtotime($rental['rental_from'] . ' +2 days'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Tracking — <?= htmlspecialchars($orderNumber) ?> | VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        /* ── Reset & Base ── */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            background: #F7F5F2;
            font-family: 'DM Sans', sans-serif;
            color: #1A1A1A;
        }
        
        /* ── Page Banner ── */
        .page-banner {
            background: linear-gradient(135deg, #1A0A0E 0%, #3E1F1F 50%, #2A1212 100%);
            padding: 60px 5% 48px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .page-banner::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(201,168,76,0.08) 0%, transparent 70%);
            border-radius: 50%;
        }
        .page-banner::after {
            content: '';
            position: absolute;
            bottom: -40%;
            left: -10%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(201,168,76,0.05) 0%, transparent 70%);
            border-radius: 50%;
        }
        .page-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            font-weight: 600;
            color: #FFFFFF;
            margin-bottom: 8px;
            position: relative;
            z-index: 1;
        }
        .page-banner h1 span {
            color: #C9A84C;
        }
        .page-banner p {
            color: rgba(255,255,255,0.6);
            font-size: 15px;
            position: relative;
            z-index: 1;
        }
        .page-banner .order-ref {
            display: inline-block;
            margin-top: 12px;
            padding: 6px 20px;
            background: rgba(201,168,76,0.15);
            border: 1px solid rgba(201,168,76,0.3);
            border-radius: 50px;
            color: #C9A84C;
            font-size: 13px;
            font-weight: 500;
            letter-spacing: 1px;
            position: relative;
            z-index: 1;
        }
        
        /* ── Tracking Container ── */
        .tracking-wrap {
            max-width: 1000px;
            margin: -30px auto 60px;
            padding: 0 5%;
            position: relative;
            z-index: 2;
        }
        
        /* ── Status Bar ── */
        .status-bar {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 24px 32px;
            margin-bottom: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1px solid #EDE8E2;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
        }
        .status-bar-left {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .status-icon {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            background: <?= $status['bg'] ?>;
            border: 2px solid <?= $status['color'] ?>;
        }
        .status-info h3 {
            font-size: 18px;
            font-weight: 600;
            color: #1A1A1A;
        }
        .status-info p {
            font-size: 13px;
            color: #8A7A6A;
            margin-top: 2px;
        }
        .status-badge {
            padding: 6px 18px;
            border-radius: 50px;
            font-size: 13px;
            font-weight: 600;
            background: <?= $status['bg'] ?>;
            color: <?= $status['color'] ?>;
            border: 1px solid <?= $status['color'] ?>20;
        }
        
        /* ── Order Summary ── */
        .order-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #EDE8E2;
            overflow: hidden;
            margin-bottom: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            transition: transform 0.2s ease;
        }
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 32px rgba(0,0,0,0.08);
        }
        .order-card-header {
            background: #FAF8F5;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            border-bottom: 1px solid #EDE8E2;
        }
        .order-id {
            font-family: 'Playfair Display', serif;
            font-size: 16px;
            font-weight: 600;
            color: #1A1A1A;
        }
        .order-id small {
            font-weight: 400;
            color: #8A7A6A;
            font-family: 'DM Sans', sans-serif;
            font-size: 12px;
        }
        .order-date {
            font-size: 13px;
            color: #8A7A6A;
        }
        .order-card-body {
            padding: 24px;
            display: flex;
            gap: 28px;
            align-items: flex-start;
            flex-wrap: wrap;
        }
        .order-saree-img {
            width: 120px;
            height: 150px;
            border-radius: 12px;
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid #EDE8E2;
            background: #F7F5F2;
        }
        .order-details { flex: 1; min-width: 200px; }
        .order-saree-name {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 4px;
        }
        .order-saree-meta {
            font-size: 13px;
            color: #8A7A6A;
            margin-bottom: 12px;
        }
        .order-saree-meta span {
            margin-right: 12px;
        }
        .order-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }
        .order-meta-item {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .order-meta-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #8A7A6A;
            font-weight: 600;
        }
        .order-meta-value {
            font-size: 14px;
            font-weight: 600;
            color: #1A1A1A;
        }
        
        /* ── Progress Bar ── */
        .progress-section {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #EDE8E2;
            padding: 32px;
            margin-bottom: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .progress-header h2 {
            font-family: 'Playfair Display', serif;
            font-size: 20px;
            font-weight: 600;
            color: #1A1A1A;
        }
        .progress-percent {
            font-size: 15px;
            font-weight: 600;
            color: #C9A84C;
        }
        .progress-track {
            width: 100%;
            height: 6px;
            background: #EDE8E2;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 32px;
            position: relative;
        }
        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #C9A84C, #E8D5A3);
            border-radius: 10px;
            transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
            width: <?= $progressPercent ?>%;
            position: relative;
        }
        .progress-bar::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 12px;
            height: 12px;
            background: #C9A84C;
            border-radius: 50%;
            box-shadow: 0 0 0 4px rgba(201,168,76,0.2);
            animation: pulse-dot 2s infinite;
        }
        @keyframes pulse-dot {
            0%, 100% { box-shadow: 0 0 0 4px rgba(201,168,76,0.2); }
            50% { box-shadow: 0 0 0 8px rgba(201,168,76,0.1); }
        }
        
        /* ── Timeline ── */
        .timeline {
            position: relative;
            padding: 0;
        }
        .timeline-item {
            display: flex;
            gap: 20px;
            padding-bottom: 28px;
            position: relative;
        }
        .timeline-item:last-child { padding-bottom: 0; }
        .timeline-item:not(:last-child)::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 36px;
            bottom: 0;
            width: 2px;
            background: #EDE8E2;
        }
        .timeline-item.active:not(:last-child)::before {
            background: linear-gradient(180deg, #C9A84C, #EDE8E2);
        }
        .timeline-dot {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            background: #FFFFFF;
            border: 2px solid #EDE8E2;
            transition: all 0.4s ease;
            position: relative;
            z-index: 1;
        }
        .timeline-item.completed .timeline-dot {
            background: #059669;
            border-color: #059669;
            color: #FFFFFF;
        }
        .timeline-item.active .timeline-dot {
            background: #C9A84C;
            border-color: #C9A84C;
            color: #FFFFFF;
            box-shadow: 0 0 0 6px rgba(201,168,76,0.15);
            animation: pulse-ring 2s infinite;
        }
        @keyframes pulse-ring {
            0%, 100% { box-shadow: 0 0 0 6px rgba(201,168,76,0.15); }
            50% { box-shadow: 0 0 0 12px rgba(201,168,76,0.05); }
        }
        .timeline-item.pending .timeline-dot {
            background: #F3F4F6;
            border-color: #D1D5DB;
            color: #9CA3AF;
        }
        .timeline-content {
            flex: 1;
            padding-top: 2px;
        }
        .timeline-title {
            font-size: 15px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 2px;
        }
        .timeline-item.active .timeline-title {
            color: #C9A84C;
        }
        .timeline-item.completed .timeline-title {
            color: #059669;
        }
        .timeline-desc {
            font-size: 13px;
            color: #8A7A6A;
            line-height: 1.5;
        }
        .timeline-time {
            font-size: 11px;
            color: #B0A8A0;
            margin-top: 4px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .timeline-time svg {
            width: 14px;
            height: 14px;
        }
        .current-badge {
            display: inline-block;
            background: #C9A84C;
            color: #1A1A1A;
            font-size: 10px;
            font-weight: 700;
            padding: 2px 10px;
            border-radius: 50px;
            margin-left: 8px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            vertical-align: middle;
        }
        
        /* ── Delivery Info ── */
        .delivery-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #EDE8E2;
            padding: 24px 28px;
            margin-bottom: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .delivery-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #1A1A1A;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .delivery-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }
        .delivery-info-item {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .delivery-info-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #8A7A6A;
            font-weight: 600;
        }
        .delivery-info-value {
            font-size: 14px;
            font-weight: 500;
            color: #1A1A1A;
        }
        
        /* ── Price Summary ── */
        .price-summary-card {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #EDE8E2;
            padding: 24px 28px;
            margin-bottom: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }
        .price-summary-card h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #1A1A1A;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .ps-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 14px;
            color: #4A3A2A;
            border-bottom: 1px solid #F0EBE4;
        }
        .ps-row:last-child { border-bottom: none; }
        .ps-row.total {
            font-size: 18px;
            font-weight: 700;
            color: #6B1F2A;
            padding-top: 14px;
            margin-top: 4px;
            border-top: 2px solid #EDE8E2;
        }
        .ps-row.deposit span:last-child {
            color: #059669;
            font-weight: 600;
        }
        .ps-row .highlight {
            color: #C9A84C;
        }
        
        /* ── Actions ── */
        .actions-section {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            justify-content: center;
            margin-top: 8px;
        }
        .btn {
            padding: 10px 24px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
            cursor: pointer;
        }
        .btn-primary {
            background: #6B1F2A;
            color: #FFFFFF;
        }
        .btn-primary:hover {
            background: #4A1520;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(107,31,42,0.2);
        }
        .btn-outline {
            background: transparent;
            color: #6B1F2A;
            border: 2px solid #6B1F2A;
        }
        .btn-outline:hover {
            background: #6B1F2A;
            color: #FFFFFF;
            transform: translateY(-2px);
        }
        .btn-secondary {
            background: #EDE8E2;
            color: #4A3A2A;
        }
        .btn-secondary:hover {
            background: #D5CDC4;
            transform: translateY(-2px);
        }
        .btn-gold {
            background: #C9A84C;
            color: #1A1A1A;
        }
        .btn-gold:hover {
            background: #B8973A;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(201,168,76,0.3);
        }
        
        /* ── Cancelled State ── */
        .cancelled-banner {
            background: linear-gradient(135deg, #FEF2F2, #FEE2E2);
            border: 1px solid #FCA5A5;
            border-radius: 16px;
            padding: 32px;
            text-align: center;
            margin-bottom: 32px;
        }
        .cancelled-banner .icon {
            font-size: 48px;
            display: block;
            margin-bottom: 12px;
        }
        .cancelled-banner h3 {
            color: #DC2626;
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            margin-bottom: 8px;
        }
        .cancelled-banner p {
            color: #7F1D1D;
            font-size: 14px;
            max-width: 500px;
            margin: 0 auto;
        }
        
        /* ── Responsive ── */
        @media (max-width: 768px) {
            .page-banner {
                padding: 40px 5% 32px;
            }
            .page-banner h1 {
                font-size: 28px;
            }
            
            .tracking-wrap {
                margin-top: -20px;
                padding: 0 4%;
            }
            
            .status-bar {
                padding: 18px 20px;
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
            .status-bar-left {
                justify-content: center;
            }
            
            .order-card-body {
                flex-direction: column;
                align-items: center;
                text-align: center;
                padding: 20px;
            }
            .order-saree-img {
                width: 100px;
                height: 130px;
            }
            .order-meta-grid {
                grid-template-columns: 1fr 1fr;
            }
            
            .progress-section {
                padding: 20px;
            }
            .progress-header {
                flex-direction: column;
                gap: 4px;
                align-items: flex-start;
            }
            
            .delivery-card,
            .price-summary-card {
                padding: 20px;
            }
            .delivery-info-grid {
                grid-template-columns: 1fr;
            }
            
            .timeline-item {
                gap: 14px;
            }
            .timeline-dot {
                width: 28px;
                height: 28px;
                font-size: 12px;
            }
            .timeline-item:not(:last-child)::before {
                left: 13px;
                top: 32px;
            }
            
            .actions-section {
                flex-direction: column;
                align-items: stretch;
            }
            .btn {
                justify-content: center;
                padding: 12px 20px;
            }
        }
        
        @media (max-width: 480px) {
            .page-banner h1 {
                font-size: 24px;
            }
            .order-card-header {
                flex-direction: column;
                align-items: flex-start;
                padding: 14px 16px;
            }
            .order-meta-grid {
                grid-template-columns: 1fr;
                gap: 8px;
            }
            .order-saree-name {
                font-size: 17px;
            }
            .status-badge {
                font-size: 12px;
                padding: 4px 14px;
            }
            .status-icon {
                width: 44px;
                height: 44px;
                font-size: 20px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- ─── PAGE BANNER ─── -->
<div class="page-banner">
    <h1>Order <span>Tracking</span></h1>
    <p>Real-time updates on your rental journey</p>
    <div class="order-ref">🔖 <?= htmlspecialchars($orderNumber) ?></div>
</div>

<div class="tracking-wrap">

    <!-- ─── STATUS BAR ─── -->
    <div class="status-bar">
        <div class="status-bar-left">
            <div class="status-icon"><?= $status['icon'] ?></div>
            <div class="status-info">
                <h3>Order <?= $status['label'] ?></h3>
                <p>Last updated: <?= date('d M Y, h:i A') ?></p>
            </div>
        </div>
        <span class="status-badge"><?= $status['label'] ?></span>
    </div>

    <!-- ─── ORDER SUMMARY ─── -->
    <div class="order-card">
        <div class="order-card-header">
            <div>
                <div class="order-id">
                    <?= htmlspecialchars($orderNumber) ?>
                    <small>• <?= date('d M Y', strtotime($rental['created_at'])) ?></small>
                </div>
            </div>
            <span class="order-date">📅 <?= date('d M Y, h:i A', strtotime($rental['created_at'])) ?></span>
        </div>

        <div class="order-card-body">
            <img src="<?= htmlspecialchars($src, ENT_QUOTES, 'UTF-8') ?>"
                 alt="<?= htmlspecialchars($rental['saree_name'], ENT_QUOTES, 'UTF-8') ?>"
                 class="order-saree-img"
                 loading="lazy"
                 onerror="this.onerror=null;this.src='https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=200'">

            <div class="order-details">
                <div class="order-saree-name"><?= htmlspecialchars($rental['saree_name']) ?></div>
                <div class="order-saree-meta">
                    <span><?= htmlspecialchars($rental['occasion']) ?></span>
                    <span>•</span>
                    <span><?= htmlspecialchars($rental['fabric']) ?></span>
                    <span>•</span>
                    <span>₹<?= number_format($rental['price_per_day']) ?>/day</span>
                </div>

                <div class="order-meta-grid">
                    <div class="order-meta-item">
                        <span class="order-meta-label">Pickup Date</span>
                        <span class="order-meta-value">
                            <?= date('d M Y', strtotime($rental['rental_from'])) ?>
                        </span>
                    </div>
                    <div class="order-meta-item">
                        <span class="order-meta-label">Return Date</span>
                        <span class="order-meta-value">
                            <?= date('d M Y', strtotime($rental['rental_to'])) ?>
                        </span>
                    </div>
                    <div class="order-meta-item">
                        <span class="order-meta-label">Duration</span>
                        <span class="order-meta-value">
                            <?= $rental['total_days'] ?> day<?= $rental['total_days'] > 1 ? 's' : '' ?>
                        </span>
                    </div>
                    <div class="order-meta-item">
                        <span class="order-meta-label">Payment</span>
                        <span class="order-meta-value">
                            <?= ucfirst(htmlspecialchars($rental['payment_method'])) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($rental['status'] === 'cancelled'): ?>
        <!-- ─── CANCELLED ─── -->
        <div class="cancelled-banner">
            <span class="icon">❌</span>
            <h3>Order Cancelled</h3>
            <p>This order has been cancelled. Your deposit will be refunded within 5-7 business days.</p>
        </div>
    <?php else: ?>

    <!-- ─── PROGRESS & TIMELINE ─── -->
    <div class="progress-section">
        <div class="progress-header">
            <h2>🚀 Order Progress</h2>
            <span class="progress-percent"><?= round($progressPercent) ?>% Complete</span>
        </div>
        
        <div class="progress-track">
            <div class="progress-bar"></div>
        </div>

        <div class="timeline">
            <?php foreach ($timelineSteps as $key => $step):
                $stepIdx = array_search($key, $statusKeys);
                $isCompleted = $stepIdx !== false && $stepIdx < $currentIdx;
                $isActive = $stepIdx !== false && $stepIdx === $currentIdx;
                $isPending = $stepIdx !== false && $stepIdx > $currentIdx;
                $itemClass = $isCompleted ? 'completed' : ($isActive ? 'active' : 'pending');
            ?>
            <div class="timeline-item <?= $itemClass ?>">
                <div class="timeline-dot"><?= $step['icon'] ?></div>
                <div class="timeline-content">
                    <div class="timeline-title">
                        <?= $step['title'] ?>
                        <?php if ($isActive): ?>
                            <span class="current-badge">Current</span>
                        <?php endif; ?>
                    </div>
                    <div class="timeline-desc"><?= $step['description'] ?></div>
                    <div class="timeline-time">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 6v6l4 2"/>
                        </svg>
                        <?= $step['time'] ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- ─── DELIVERY INFO ─── -->
    <div class="delivery-card">
        <h3>📍 Delivery Details</h3>
        <div class="delivery-info-grid">
            <div class="delivery-info-item">
                <span class="delivery-info-label">Recipient</span>
                <span class="delivery-info-value"><?= htmlspecialchars($rental['user_name']) ?></span>
            </div>
            <div class="delivery-info-item">
                <span class="delivery-info-label">Phone</span>
                <span class="delivery-info-value"><?= htmlspecialchars($rental['phone']) ?></span>
            </div>
            <div class="delivery-info-item">
                <span class="delivery-info-label">Address</span>
                <span class="delivery-info-value"><?= htmlspecialchars($rental['address']) ?></span>
            </div>
            <div class="delivery-info-item">
                <span class="delivery-info-label">City / Pincode</span>
                <span class="delivery-info-value"><?= htmlspecialchars($rental['city']) ?> • <?= htmlspecialchars($rental['pincode']) ?></span>
            </div>
            <?php if ($rental['status'] !== 'cancelled' && $rental['status'] !== 'completed'): ?>
            <div class="delivery-info-item">
                <span class="delivery-info-label">Est. Delivery</span>
                <span class="delivery-info-value" style="color:#059669;"><?= $estDelivery ?></span>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ─── PRICE SUMMARY ─── -->
    <div class="price-summary-card">
        <h3>💰 Price Summary</h3>
        <div class="ps-row">
            <span>Rental Amount (<?= $rental['total_days'] ?> days)</span>
            <span>₹<?= number_format($rental['rental_amount'] ?? $rental['price_per_day'] * $rental['total_days']) ?></span>
        </div>
        <div class="ps-row deposit">
            <span>Security Deposit <span style="color:#8A7A6A;font-weight:400;">(refundable)</span></span>
            <span>+ ₹<?= number_format($rental['deposit_amount']) ?></span>
        </div>
        <?php if (!empty($rental['discount_amount']) && $rental['discount_amount'] > 0): ?>
        <div class="ps-row" style="color:#059669;">
            <span>Discount Applied</span>
            <span>- ₹<?= number_format($rental['discount_amount']) ?></span>
        </div>
        <?php endif; ?>
        <div class="ps-row total">
            <span>Total Paid</span>
            <span>₹<?= number_format($rental['total_amount']) ?></span>
        </div>
    </div>

    <!-- ─── ACTIONS ─── -->
    <div class="actions-section">
        <a href="<?= url("my-rentals.php") ?>" class="btn btn-secondary">
            ← Back to Rentals
        </a>
        <?php if ($rental['status'] === 'active' || $rental['status'] === 'confirmed'): ?>
            <a href="<?= url('return-request.php?id=' . ($rental['id'])) ?>" class="btn btn-gold">
                🔄 Request Return
            </a>
        <?php endif; ?>
        <?php if ($rental['status'] === 'pending'): ?>
            <a href="<?= url("contact.php") ?>" class="btn btn-outline">
                💬 Contact Support
            </a>
        <?php endif; ?>
        <a href="<?= url('receipt.php?id=' . ($rental['id'])) ?>" class="btn btn-primary">
            📄 Download Receipt
        </a>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>

<!-- ─── ANIMATION ─── -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Animate progress bar on load
    const progressBar = document.querySelector('.progress-bar');
    if (progressBar) {
        const width = progressBar.style.width;
        progressBar.style.width = '0%';
        setTimeout(() => {
            progressBar.style.width = width;
        }, 100);
    }
    
    // Animate timeline items on scroll
    const observerOptions = {
        threshold: 0.2,
        rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver(function(entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '1';
                entry.target.style.transform = 'translateX(0)';
            }
        });
    }, observerOptions);
    
    document.querySelectorAll('.timeline-item').forEach((item, index) => {
        item.style.opacity = '0';
        item.style.transform = 'translateX(-20px)';
        item.style.transition = `all 0.5s ease ${index * 0.1}s`;
        observer.observe(item);
    });
});
</script>
</body>
</html>