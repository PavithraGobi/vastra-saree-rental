<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$rentalId = (int)($_GET['id'] ?? 0);
if (!$rentalId) {
    header('Location: /vastra/my-rentals.php');
    exit;
}

// Fetch rental — must belong to this user
$stmt = $pdo->prepare("
    SELECT r.*, s.name AS saree_name, s.image, s.fabric, s.occasion,
           s.price_per_day, u.name AS user_name, u.phone, u.email
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    JOIN users u ON r.user_id = u.id
    WHERE r.id = ? AND r.user_id = ?
");
$stmt->execute([$rentalId, $_SESSION['user_id']]);
$rental = $stmt->fetch();

if (!$rental) {
    header('Location: /vastra/my-rentals.php');
    exit;
}

$img = $rental['image'];
$src = str_starts_with($img, 'http') ? $img : '/vastra/uploads/sarees/' . $img;

// Timeline steps
$steps = [
    'confirmed'  => ['✅', 'Booking Confirmed',  'Your booking has been confirmed successfully.'],
    'dispatched' => ['🚚', 'Saree Dispatched',   'Your saree is on the way to your address.'],
    'delivered'  => ['📦', 'Saree Delivered',    'Saree delivered to your address. Enjoy your occasion!'],
    'returned'   => ['🔄', 'Saree Returned',     'Saree returned safely. Deposit will be refunded shortly.'],
];

$statusOrder = ['confirmed', 'dispatched', 'delivered', 'returned'];
$currentIdx  = array_search($rental['status'], $statusOrder);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Tracking — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        .tracking-wrap {
            max-width: 900px;
            margin: 0 auto;
            padding: 48px 5%;
        }

        /* Order summary card */
        .order-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            overflow: hidden;
            margin-bottom: 32px;
            box-shadow: var(--shadow);
        }
        .order-card-header {
            background: var(--dark-brown);
            padding: 18px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .order-id {
            font-family: 'Playfair Display', Georgia, serif;
            color: var(--gold);
            font-size: 1.1rem;
        }
        .order-date {
            color: rgba(253,248,242,0.6);
            font-size: 0.82rem;
        }
        .order-card-body {
            padding: 24px;
            display: flex;
            gap: 24px;
            align-items: flex-start;
            flex-wrap: wrap;
        }
        .order-saree-img {
            width: 100px; height: 120px;
            border-radius: var(--radius);
            object-fit: cover;
            flex-shrink: 0;
            border: 1px solid var(--border);
        }
        .order-details { flex: 1; min-width: 200px; }
        .order-saree-name {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.2rem;
            color: var(--charcoal);
            margin-bottom: 8px;
        }
        .order-meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 12px;
        }
        .order-meta-item { display: flex; flex-direction: column; gap: 2px; }
        .order-meta-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--light-text);
        }
        .order-meta-value {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--charcoal);
        }

        /* Timeline */
        .timeline-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            padding: 32px;
            margin-bottom: 32px;
            box-shadow: var(--shadow);
        }
        .timeline-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.3rem;
            color: var(--maroon);
            margin-bottom: 32px;
        }
        .timeline {
            position: relative;
            padding-left: 40px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 16px;
            top: 0; bottom: 0;
            width: 2px;
            background: var(--border);
        }
        .timeline-step {
            position: relative;
            padding-bottom: 36px;
        }
        .timeline-step:last-child { padding-bottom: 0; }

        .timeline-dot {
            position: absolute;
            left: -32px;
            top: 2px;
            width: 32px; height: 32px;
            border-radius: 50%;
            background: var(--white);
            border: 2px solid var(--border);
            display: flex; align-items: center; justify-content: center;
            font-size: 0.9rem;
            z-index: 1;
            transition: all 0.3s ease;
        }
        .timeline-step.done .timeline-dot {
            background: var(--maroon);
            border-color: var(--maroon);
        }
        .timeline-step.current .timeline-dot {
            background: var(--gold);
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(201,168,76,0.2);
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 4px rgba(201,168,76,0.2); }
            50%       { box-shadow: 0 0 0 8px rgba(201,168,76,0.1); }
        }

        .timeline-content { padding-left: 8px; }
        .timeline-step-title {
            font-weight: 700;
            font-size: 0.95rem;
            color: var(--light-text);
            margin-bottom: 4px;
        }
        .timeline-step.done .timeline-step-title,
        .timeline-step.current .timeline-step-title {
            color: var(--charcoal);
        }
        .timeline-step-desc {
            font-size: 0.82rem;
            color: var(--light-text);
            line-height: 1.6;
        }
        .timeline-step.current .timeline-step-desc {
            color: var(--maroon);
            font-weight: 500;
        }
        .current-badge {
            display: inline-block;
            background: var(--gold);
            color: var(--dark-brown);
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 50px;
            margin-left: 8px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            vertical-align: middle;
        }

        /* Delivery info */
        .delivery-card {
            background: var(--cream-dark);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            padding: 24px;
            margin-bottom: 32px;
        }
        .delivery-card h3 {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.1rem;
            color: var(--charcoal);
            margin-bottom: 16px;
        }
        .delivery-info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .delivery-info-item { display: flex; flex-direction: column; gap: 4px; }
        .delivery-info-label {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--light-text);
        }
        .delivery-info-value {
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--charcoal);
        }

        /* Cancelled state */
        .cancelled-banner {
            background: #FFF5F5;
            border: 1px solid #FCA5A5;
            border-radius: var(--radius-lg);
            padding: 24px;
            text-align: center;
            margin-bottom: 32px;
        }
        .cancelled-banner h3 {
            color: #C53030;
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.2rem;
            margin-bottom: 8px;
        }

        /* Price summary */
        .price-summary-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            padding: 24px;
            box-shadow: var(--shadow);
        }
        .price-summary-card h3 {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.1rem;
            color: var(--charcoal);
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }
        .ps-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.88rem;
            padding: 8px 0;
            color: var(--light-text);
            border-bottom: 1px dashed var(--border);
        }
        .ps-row:last-child { border-bottom: none; }
        .ps-row.total {
            font-size: 1rem;
            font-weight: 700;
            color: var(--maroon);
            padding-top: 12px;
        }
        .ps-row.deposit-note span:last-child {
            color: #276749;
            font-weight: 600;
        }

        @media (max-width: 600px) {
            .order-meta-grid { grid-template-columns: 1fr; }
            .delivery-info-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>📦 Order Tracking</h1>
    <p>Track your saree rental status</p>
</div>

<div class="tracking-wrap">

    <!-- Order Summary Card -->
    <div class="order-card">
        <div class="order-card-header">
            <div>
                <div class="order-id">Order #<?= $rental['id'] ?></div>
                <div class="order-date">
                    Booked on <?= date('d M Y, h:i A', strtotime($rental['created_at'])) ?>
                </div>
            </div>
            <span class="rental-status status-<?= $rental['status'] ?>">
                <?= ucfirst($rental['status']) ?>
            </span>
        </div>

        <div class="order-card-body">
            <img src="<?= htmlspecialchars($src) ?>"
                 alt="<?= htmlspecialchars($rental['saree_name']) ?>"
                 class="order-saree-img"
                 onerror="this.src='https://images.unsplash.com/photo-1610030469983-98e550d6193c?w=200'">

            <div class="order-details">
                <div class="order-saree-name"><?= htmlspecialchars($rental['saree_name']) ?></div>
                <div style="font-size:0.82rem; color:var(--light-text);">
                    <?= htmlspecialchars($rental['occasion']) ?> •
                    <?= htmlspecialchars($rental['fabric']) ?>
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
                            <?= htmlspecialchars($rental['payment_method']) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($rental['status'] === 'cancelled'): ?>
        <!-- Cancelled -->
        <div class="cancelled-banner">
            <h3>❌ Order Cancelled</h3>
            <p style="color:#C53030; font-size:0.9rem;">
                This order has been cancelled.
                If you paid a deposit, it will be refunded within 5-7 business days.
            </p>
        </div>

    <?php else: ?>
        <!-- Timeline -->
        <div class="timeline-card">
            <h2 class="timeline-title">🗺️ Tracking Timeline</h2>

            <div class="timeline">
                <?php foreach ($steps as $key => [$icon, $title, $desc]):
                    $stepIdx = array_search($key, $statusOrder);
                    $isDone    = $stepIdx < $currentIdx;
                    $isCurrent = $stepIdx === $currentIdx;
                    $stepClass = $isDone ? 'done' : ($isCurrent ? 'current' : '');
                ?>
                    <div class="timeline-step <?= $stepClass ?>">
                        <div class="timeline-dot">
                            <?php if ($isDone): ?>✓
                            <?php elseif ($isCurrent): ?><?= $icon ?>
                            <?php else: ?><?= $icon ?>
                            <?php endif; ?>
                        </div>
                        <div class="timeline-content">
                            <div class="timeline-step-title">
                                <?= $title ?>
                                <?php if ($isCurrent): ?>
                                    <span class="current-badge">Current</span>
                                <?php endif; ?>
                            </div>
                            <div class="timeline-step-desc"><?= $desc ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Delivery Info -->
    <div class="delivery-card">
        <h3>📍 Delivery Details</h3>
        <div class="delivery-info-grid">
            <div class="delivery-info-item">
                <span class="delivery-info-label">Deliver To</span>
                <span class="delivery-info-value"><?= htmlspecialchars($rental['user_name']) ?></span>
            </div>
            <div class="delivery-info-item">
                <span class="delivery-info-label">City</span>
                <span class="delivery-info-value"><?= htmlspecialchars($rental['city']) ?></span>
            </div>
            <div class="delivery-info-item">
                <span class="delivery-info-label">Pincode</span>
                <span class="delivery-info-value"><?= htmlspecialchars($rental['pincode']) ?></span>
            </div>
            <div class="delivery-info-item">
                <span class="delivery-info-label">Address</span>
                <span class="delivery-info-value"><?= htmlspecialchars($rental['address']) ?></span>
            </div>
        </div>
    </div>

    <!-- Price Summary -->
    <div class="price-summary-card">
        <h3>💰 Price Summary</h3>
        <div class="ps-row">
            <span>Rental Amount</span>
            <span>₹<?= number_format($rental['rental_amount']) ?></span>
        </div>
        <div class="ps-row deposit-note">
            <span>Security Deposit</span>
            <span>₹<?= number_format($rental['deposit_amount']) ?> (refundable)</span>
        </div>
        <div class="ps-row total">
            <span>Total Paid</span>
            <span>₹<?= number_format($rental['total_amount']) ?></span>
        </div>
    </div>

    <!-- Back button -->
    <div style="text-align:center; margin-top:32px;">
        <a href="/vastra/my-rentals.php" class="btn btn-outline">
            ← Back to My Rentals
        </a>
    </div>

</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
</body>
</html>