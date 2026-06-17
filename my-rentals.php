<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$stmt = $pdo->prepare("
    SELECT r.*, s.name, s.image, s.fabric, s.occasion, s.price_per_day
    FROM rentals r
    JOIN sarees s ON r.saree_id = s.id
    WHERE r.user_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$rentals = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Rentals — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .rentals-page {
            background: #FAFAFA;
            min-height: 100vh;
        }
        
        /* Banner */
        .page-banner {
            background: linear-gradient(135deg, #1a0a0e, #3E1F1F);
            text-align: center;
            padding: 48px 5%;
        }
        .page-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            color: #fff;
            font-weight: 500;
            margin-bottom: 8px;
        }
        .page-banner p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }
        
        /* Container */
        .rentals-wrap {
            max-width: 900px;
            margin: 0 auto;
            padding: 48px 5%;
        }
        
        /* Rental Card */
        .rental-card {
            background: #FFFFFF;
            border-radius: 16px;
            margin-bottom: 24px;
            overflow: hidden;
            border: 1px solid #EAEAEA;
            transition: all 0.2s;
        }
        .rental-card:hover {
            border-color: #C9A84C;
            box-shadow: 0 8px 24px rgba(0,0,0,0.05);
        }
        
        /* Card Header */
        .card-header {
            display: flex;
            gap: 20px;
            padding: 20px;
            border-bottom: 1px solid #F0F0F0;
        }
        .rental-img {
            width: 100px;
            height: 120px;
            flex-shrink: 0;
            background: #F5F5F5;
            border-radius: 12px;
            overflow: hidden;
        }
        .rental-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .rental-info {
            flex: 1;
        }
        .rental-name {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 4px;
        }
        .rental-sub {
            font-size: 12px;
            color: #888;
            margin-bottom: 12px;
        }
        .rental-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
        }
        .status-confirmed { background: #E8F5E9; color: #2E7D32; }
        .status-active { background: #E3F2FD; color: #1565C0; }
        .status-returned { background: #F3E5F5; color: #7B1FA2; }
        .status-cancelled { background: #FFEBEE; color: #C62828; }
        
        /* Card Body */
        .card-body {
            padding: 20px;
            border-bottom: 1px solid #F0F0F0;
        }
        .dates {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .date-box {
            background: #F8F8F8;
            padding: 8px 16px;
            border-radius: 12px;
            text-align: center;
        }
        .date-label {
            font-size: 10px;
            color: #999;
            text-transform: uppercase;
        }
        .date-value {
            font-size: 14px;
            font-weight: 600;
            color: #333;
        }
        .arrow {
            color: #C9A84C;
            font-size: 18px;
        }
        
        .pricing {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
        }
        .price-item {
            text-align: center;
        }
        .price-label {
            font-size: 10px;
            color: #999;
            text-transform: uppercase;
        }
        .price-amount {
            font-size: 16px;
            font-weight: 700;
            color: #1A1A1A;
        }
        .price-amount.deposit {
            color: #2E7D32;
        }
        
        /* Card Footer */
        .card-footer {
            padding: 16px 20px;
            background: #F8F8F8;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }
        .btn-sm {
            padding: 8px 16px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-outline {
            border: 1px solid #DDD;
            color: #666;
            background: #fff;
        }
        .btn-outline:hover {
            border-color: #C9A84C;
            color: #6B1F2A;
        }
        .btn-gold {
            background: #C9A84C;
            color: #1A1A1A;
            border: none;
        }
        .btn-gold:hover {
            background: #D4B85C;
        }
        .payment-method {
            font-size: 12px;
            color: #888;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px;
            background: #fff;
            border-radius: 16px;
            border: 1px solid #EAEAEA;
        }
        .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        .empty-state p {
            color: #888;
            margin-bottom: 20px;
        }
        
        @media (max-width: 600px) {
            .card-header {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            .rental-img {
                width: 120px;
                height: 140px;
            }
            .card-footer {
                flex-direction: column;
            }
            .dates {
                justify-content: center;
            }
            .pricing {
                justify-content: center;
            }
        }
    </style>
</head>
<body class="rentals-page">

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>My Rentals</h1>
    <p>View and manage your saree bookings</p>
</div>

<div class="rentals-wrap">

    <?php if (empty($rentals)): ?>
        <div class="empty-state">
            <div class="empty-icon">🥻</div>
            <p>No rentals yet</p>
            <a href="/vastra/browse.php" class="btn-gold btn-sm" style="padding: 10px 24px;">Browse Sarees →</a>
        </div>
    <?php else: ?>
        <?php foreach ($rentals as $r):
            $img = $r['image'];
            $src = str_starts_with($img, 'http') ? $img : '/vastra/uploads/sarees/' . $img;
            
            $statusClass = match($r['status']) {
                'confirmed' => 'status-confirmed',
                'active' => 'status-active',
                'returned' => 'status-returned',
                'cancelled' => 'status-cancelled',
                default => 'status-confirmed'
            };
            
            $statusText = match($r['status']) {
                'confirmed' => 'Confirmed',
                'active' => 'Active',
                'returned' => 'Returned',
                'cancelled' => 'Cancelled',
                default => ucfirst($r['status'])
            };
        ?>
        <div class="rental-card">
            <div class="card-header">
                <div class="rental-img">
                    <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($r['name']) ?>">
                </div>
                <div class="rental-info">
                    <div class="rental-name"><?= htmlspecialchars($r['name']) ?></div>
                    <div class="rental-sub"><?= htmlspecialchars($r['occasion']) ?> • <?= htmlspecialchars($r['fabric']) ?></div>
                    <span class="rental-status <?= $statusClass ?>"><?= $statusText ?></span>
                </div>
            </div>
            
            <div class="card-body">
                <div class="dates">
                    <div class="date-box">
                        <div class="date-label">Pickup</div>
                        <div class="date-value"><?= date('d M Y', strtotime($r['rental_from'])) ?></div>
                    </div>
                    <div class="arrow">→</div>
                    <div class="date-box">
                        <div class="date-label">Return</div>
                        <div class="date-value"><?= date('d M Y', strtotime($r['rental_to'])) ?></div>
                    </div>
                </div>
                
                <div class="pricing">
                    <div class="price-item">
                        <div class="price-label">Rental</div>
                        <div class="price-amount">₹<?= number_format($r['rental_amount']) ?></div>
                    </div>
                    <div class="price-item">
                        <div class="price-label">Deposit</div>
                        <div class="price-amount deposit">₹<?= number_format($r['deposit_amount']) ?></div>
                    </div>
                    <div class="price-item">
                        <div class="price-label">Total Paid</div>
                        <div class="price-amount">₹<?= number_format($r['total_amount']) ?></div>
                    </div>
                </div>
            </div>
            
            <div class="card-footer">
                <div class="payment-method">💳 <?= ucfirst($r['payment_method']) ?></div>
                <div style="display: flex; gap: 10px;">
                    <a href="/vastra/receipt.php?id=<?= $r['id'] ?>" class="btn-sm btn-outline">📄 Receipt</a>
                    <a href="/vastra/product.php?id=<?= $r['saree_id'] ?>" class="btn-sm btn-gold">View Saree →</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
</body>
</html>