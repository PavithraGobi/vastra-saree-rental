<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
requireLogin();

$stmt = $pdo->prepare("
    SELECT c.*, s.name, s.image, s.price_per_day, s.deposit_amount, s.fabric, s.occasion
    FROM cart c
    JOIN sarees s ON c.saree_id = s.id
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll();

$rentalTotal = 0;
$depositTotal = 0;
foreach ($cartItems as $item) {
    $rentalTotal += $item['price_per_day'] * $item['total_days'];
    $depositTotal += $item['deposit_amount'];
}
$grandTotal = $rentalTotal + $depositTotal;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        .page-banner {
            background: linear-gradient(135deg, #1a0a0e, var(--dark-brown));
            padding: 48px 5%;
            text-align: center;
        }
        .page-banner h1 {
            font-family: 'Playfair Display', serif;
            font-size: 32px;
            font-weight: 500;
            color: #fff;
            margin-bottom: 8px;
        }
        .page-banner p {
            color: rgba(255,255,255,0.6);
            font-size: 14px;
        }
        
        .cart-layout {
            max-width: 1100px;
            margin: 0 auto;
            padding: 48px 5%;
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 32px;
        }
        
        /* Cart Items */
        .cart-panel {
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 8px;
            overflow: hidden;
        }
        .cart-panel-header {
            padding: 16px 20px;
            border-bottom: 1px solid var(--border);
            font-weight: 600;
            color: var(--charcoal);
        }
        .cart-item {
            display: flex;
            gap: 16px;
            padding: 16px 20px;
            border-bottom: 1px solid var(--cream-dark);
            position: relative;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        .cart-item img {
            width: 70px;
            height: 85px;
            object-fit: cover;
            border-radius: 12px;
            background: var(--cream-dark);
        }
        .cart-item-info {
            flex: 1;
        }
        .cart-item-name {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            font-weight: 600;
            color: var(--charcoal);
            margin-bottom: 4px;
        }
        .cart-item-dates {
            font-size: 11px;
            color: #888;
            margin-bottom: 4px;
        }
        .cart-item-meta {
            font-size: 11px;
            color: #999;
            margin-bottom: 6px;
        }
        .cart-item-price {
            font-size: 15px;
            font-weight: 700;
            color: var(--maroon);
        }
        .cart-remove {
            background: none;
            border: none;
            font-size: 14px;
            cursor: pointer;
            color: #999;
            transition: color 0.2s;
            padding: 0 8px;
        }
        .cart-remove:hover {
            color: #e53e3e;
        }
        
        /* Summary Panel */
        .summary-panel {
            background: var(--cream);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 20px;
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        .summary-panel h3 {
            font-size: 18px;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--border);
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            padding: 8px 0;
            color: #666;
        }
        .summary-row.total {
            font-size: 16px;
            font-weight: 700;
            color: var(--charcoal);
            border-top: 1px solid var(--border);
            margin-top: 8px;
            padding-top: 12px;
        }
        .deposit-info {
            background: #F0FFF4;
            padding: 10px 12px;
            border-radius: 12px;
            font-size: 11px;
            color: #2E7D32;
            margin: 16px 0;
        }
        .checkout-btn {
            display: block;
            text-align: center;
            background: var(--maroon);
            color: var(--white);
            padding: 12px;
            border-radius: 40px;
            text-decoration: none;
            font-weight: 600;
            font-size: 13px;
            transition: background 0.2s;
        }
        .checkout-btn:hover {
            background: var(--maroon-dark);
        }
        .continue-shopping {
            display: block;
            text-align: center;
            margin-top: 12px;
            font-size: 12px;
            color: #888;
            text-decoration: none;
        }
        .continue-shopping:hover {
            color: var(--maroon);
        }
        
        .empty-state {
            max-width: 500px;
            margin: 60px auto;
            text-align: center;
            padding: 60px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 8px;
        }
        .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        
        @media (max-width: 768px) {
            .cart-layout {
                grid-template-columns: 1fr;
            }
            .summary-panel {
                position: static;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="page-banner">
    <h1>My Cart</h1>
    <p>Review your selected sarees</p>
</div>

<?php if (empty($cartItems)): ?>
    <div class="empty-state">
        <div class="empty-icon">🛒</div>
        <p>Your cart is empty</p>
        <a href="/vastra/browse.php" class="checkout-btn" style="display: inline-block; margin-top: 16px; padding: 10px 24px;">Browse Sarees →</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="cart-panel">
            <div class="cart-panel-header">Cart (<?= count($cartItems) ?> item<?= count($cartItems) > 1 ? 's' : '' ?>)</div>
            <?php foreach ($cartItems as $item):
                $img = $item['image'];
                $src = str_starts_with($img, 'http') ? $img : '/vastra/uploads/sarees/' . $img;
                $itemRental = $item['price_per_day'] * $item['total_days'];
            ?>
                <div class="cart-item" id="cart-item-<?= $item['id'] ?>">
                    <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                    <div class="cart-item-info">
                        <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="cart-item-dates">📅 <?= date('d M', strtotime($item['rental_from'])) ?> → <?= date('d M Y', strtotime($item['rental_to'])) ?> (<?= $item['total_days'] ?>d)</div>
                        <div class="cart-item-meta"><?= htmlspecialchars($item['occasion']) ?> • <?= htmlspecialchars($item['fabric']) ?></div>
                        <div class="cart-item-price">₹<?= number_format($itemRental + $item['deposit_amount']) ?></div>
                    </div>
                    <button class="cart-remove" onclick="removeFromCart(<?= $item['id'] ?>)" title="Remove">✕</button>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="summary-panel">
            <h3>Order Summary</h3>
            <div class="summary-row"><span>Rental Total</span><span>₹<?= number_format($rentalTotal) ?></span></div>
            <div class="summary-row"><span>Refundable Deposit</span><span>₹<?= number_format($depositTotal) ?></span></div>
            <div class="summary-row total"><span>Total Payable</span><span>₹<?= number_format($grandTotal) ?></span></div>
            <div class="deposit-info">🔒 Deposit of ₹<?= number_format($depositTotal) ?> is fully refundable</div>
            <a href="/vastra/checkout.php" class="checkout-btn">Proceed to Checkout →</a>
            <a href="/vastra/browse.php" class="continue-shopping">← Continue Shopping</a>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
<script>
function removeFromCart(cartId) {
    fetch('/vastra/ajax/remove-from-cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ cart_id: cartId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            document.getElementById('cart-item-' + cartId).remove();
            updateCartCount();
            showToast('Item removed');
            if (document.querySelectorAll('.cart-item').length === 0) {
                location.reload();
            }
        }
    });
}
</script>
</body>
</html>