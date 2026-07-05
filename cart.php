<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/cart_helper.php';
requireLogin();

// Get cart items - using rental_from and rental_to
$stmt = $pdo->prepare("
    SELECT c.*, s.name, s.image, s.price_per_day, s.deposit_amount, s.fabric, s.occasion
    FROM cart c
    JOIN sarees s ON c.saree_id = s.id
    WHERE c.user_id = ?
    ORDER BY c.added_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll();

// Calculate totals
$rentalTotal = 0;
$depositTotal = 0;
foreach ($cartItems as $item) {
    $rentalTotal += (float)($item['total_price'] ?? 0);
    $depositTotal += (float)($item['deposit'] ?? 0);
}
$grandTotal = $rentalTotal + $depositTotal;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #FAF8F5;
            font-family: 'DM Sans', sans-serif;
        }
        
        .page-banner {
            background: linear-gradient(135deg, #1a0a0e, #6B2737);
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
        
        .cart-panel {
            background: #fff;
            border: 1px solid #EDE5DB;
            border-radius: 8px;
            overflow: hidden;
        }
        .cart-panel-header {
            padding: 16px 20px;
            border-bottom: 1px solid #EDE5DB;
            font-weight: 600;
            color: #1A1A1A;
            font-size: 14px;
        }
        .cart-item {
            display: flex;
            gap: 16px;
            padding: 16px 20px;
            border-bottom: 1px solid #F5F0EA;
            position: relative;
            align-items: center;
            transition: all 0.3s ease;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        /* Gentle settle-in on load — calmer/quicker than the browse grid since these are functional rows, not browsable cards */
        .cart-item.fade-in-item {
            opacity: 0;
            transform: translateY(10px);
            animation: cartItemSettle 0.5s ease forwards;
        }
        @keyframes cartItemSettle {
            to { opacity: 1; transform: none; }
        }
        @media (prefers-reduced-motion: reduce) {
            .cart-item.fade-in-item { opacity: 1; transform: none; animation: none; }
        }
        .cart-item img {
            width: 70px;
            height: 85px;
            object-fit: cover;
            border-radius: 4px;
            background: #F5F0EA;
            flex-shrink: 0;
        }
        .cart-item-info {
            flex: 1;
            min-width: 0;
        }
        .cart-item-name {
            font-family: 'Playfair Display', serif;
            font-size: 15px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 2px;
        }
        .cart-item-dates {
            font-size: 11px;
            color: #8A7A6A;
            margin-bottom: 2px;
        }
        .cart-item-meta {
            font-size: 11px;
            color: #B0A090;
            margin-bottom: 4px;
        }
        .cart-item-price {
            font-size: 15px;
            font-weight: 700;
            color: #6B2737;
        }
        .cart-item-qty {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 4px;
        }
        .qty-btn-sm {
            width: 26px;
            height: 26px;
            border: 1px solid #EDE5DB;
            border-radius: 50%;
            background: #fff;
            font-size: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #1A1A1A;
            transition: all 0.2s;
        }
        .qty-btn-sm:hover {
            border-color: #6B2737;
            background: #FBF3F0;
        }
        .qty-display {
            font-size: 14px;
            font-weight: 600;
            min-width: 20px;
            text-align: center;
        }
        .cart-remove {
            background: none;
            border: none;
            font-size: 16px;
            cursor: pointer;
            color: #B0A090;
            transition: color 0.2s;
            padding: 4px 8px;
            align-self: flex-start;
            margin-top: 4px;
        }
        .cart-remove:hover {
            color: #e53e3e;
        }
        
        .summary-panel {
            background: #FBF8F5;
            border: 1px solid #EDE5DB;
            border-radius: 8px;
            padding: 24px;
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        .summary-panel h3 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #EDE5DB;
            color: #1A1A1A;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            padding: 8px 0;
            color: #6A5A4A;
        }
        .summary-row.total {
            font-size: 18px;
            font-weight: 700;
            color: #1A1A1A;
            border-top: 2px solid #EDE5DB;
            margin-top: 8px;
            padding-top: 14px;
        }
        .deposit-info {
            background: #F0FFF4;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 12px;
            color: #2E7D32;
            margin: 16px 0;
            border: 1px solid #C6F6D5;
        }
        .checkout-btn {
            display: block;
            text-align: center;
            background: #6B2737;
            color: #fff;
            padding: 14px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: background 0.2s;
            border: none;
            cursor: pointer;
            width: 100%;
        }
        .checkout-btn:hover {
            background: #4A1520;
        }
        .checkout-btn.disabled {
            background: #ccc;
            cursor: not-allowed;
            pointer-events: none;
        }
        .continue-shopping {
            display: block;
            text-align: center;
            margin-top: 12px;
            font-size: 13px;
            color: #8A7A6A;
            text-decoration: none;
        }
        .continue-shopping:hover {
            color: #6B2737;
        }
        
        .empty-state {
            max-width: 500px;
            margin: 60px auto;
            text-align: center;
            padding: 60px;
            background: #fff;
            border: 1px solid #EDE5DB;
            border-radius: 8px;
        }
        .empty-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
        .empty-state h3 {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            margin-bottom: 8px;
            color: #1A1A1A;
        }
        .empty-state p {
            color: #8A7A6A;
            margin-bottom: 16px;
        }
        .btn-browse {
            display: inline-block;
            padding: 12px 32px;
            background: #6B2737;
            color: #fff;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 600;
        }
        .btn-browse:hover {
            background: #4A1520;
        }
        
        .cart-conflict {
            background: #FFF5F5;
            border: 1px solid #FED7D7;
            border-radius: 8px;
            padding: 12px 16px;
            margin: 8px 0;
            font-size: 12px;
            color: #C53030;
        }
        
        @media (max-width: 768px) {
            .cart-layout {
                grid-template-columns: 1fr;
                padding: 24px 4%;
                gap: 24px;
            }
            .summary-panel {
                position: static;
            }
            .page-banner {
                padding: 32px 4%;
            }
            .page-banner h1 {
                font-size: 24px;
            }
            .cart-item {
                padding: 12px 16px;
                flex-wrap: wrap;
            }
            .cart-item img {
                width: 60px;
                height: 75px;
            }
        }
        
        @media (max-width: 480px) {
            .cart-item {
                gap: 12px;
            }
            .cart-item img {
                width: 50px;
                height: 65px;
            }
            .cart-item-name {
                font-size: 13px;
            }
            .cart-item-price {
                font-size: 13px;
            }
            .summary-panel {
                padding: 16px;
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
        <h3>Your cart is empty</h3>
        <p>Looks like you haven't added any sarees yet.<br>Browse our collection and rent your perfect look.</p>
        <a href="<?= url("browse.php") ?>" class="btn-browse">Browse Sarees →</a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="cart-panel">
            <div class="cart-panel-header">
                Cart (<?= count($cartItems) ?> item<?= count($cartItems) > 1 ? 's' : '' ?>)
            </div>
            <?php foreach ($cartItems as $idx => $item):
                $img = $item['image'];
                $src = !empty($img) 
                    ? (str_starts_with($img, 'http') ? $img : url('uploads/sarees/') . $img)
                    : asset('placeholder.svg');
                $itemTotal = (float)($item['total_price'] ?? 0) + (float)($item['deposit'] ?? 0);
                $rentalDays = (int)($item['total_days'] ?? 3);
                
                // Format dates
                $rentalFrom = !empty($item['rental_from']) ? date('d M', strtotime($item['rental_from'])) : 'Today';
                $rentalTo = !empty($item['rental_to']) ? date('d M Y', strtotime($item['rental_to'])) : date('d M Y', strtotime('+3 days'));
            ?>
                <div class="cart-item fade-in-item" id="cart-item-<?= $item['id'] ?>" style="animation-delay:<?= min($idx * 0.06, 0.3) ?>s;">
                    <img src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($item['name']) ?>" 
                         onerror="this.src='<?= asset('placeholder.svg') ?>'">
                    <div class="cart-item-info">
                        <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="cart-item-dates">
                            📅 <?= $rentalFrom ?> → <?= $rentalTo ?> (<?= $rentalDays ?> days)
                        </div>
                        <div class="cart-item-meta"><?= htmlspecialchars($item['occasion'] ?? '') ?> • <?= htmlspecialchars($item['fabric'] ?? '') ?></div>
                        <div class="cart-item-price">₹<?= number_format($itemTotal) ?></div>
                        <div class="cart-item-qty">
                            <button class="qty-btn-sm" onclick="updateQty(<?= $item['id'] ?>, -1)">−</button>
                            <span class="qty-display" id="qty-<?= $item['id'] ?>"><?= $item['quantity'] ?></span>
                            <button class="qty-btn-sm" onclick="updateQty(<?= $item['id'] ?>, 1)">+</button>
                        </div>
                    </div>
                    <button class="cart-remove" onclick="removeFromCart(<?= $item['id'] ?>)" title="Remove">✕</button>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="summary-panel">
            <h3>Order Summary</h3>
            <div class="summary-row">
                <span>Rental Total</span>
                <span>₹<?= number_format($rentalTotal) ?></span>
            </div>
            <div class="summary-row">
                <span>Refundable Deposit</span>
                <span>₹<?= number_format($depositTotal) ?></span>
            </div>
            <div class="summary-row total">
                <span>Total Payable</span>
                <span>₹<?= number_format($grandTotal) ?></span>
            </div>
            <div class="deposit-info">
                🔒 Deposit of ₹<?= number_format($depositTotal) ?> is fully refundable
            </div>
            <a href="<?= url("checkout.php") ?>" class="checkout-btn">Proceed to Checkout →</a>
            <a href="<?= url("browse.php") ?>" class="continue-shopping">← Continue Shopping</a>
        </div>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
function removeFromCart(cartId) {
    const itemEl = document.getElementById('cart-item-' + cartId);
    if (!itemEl) return;
    const btn = itemEl.querySelector('.cart-remove');
    if (btn) { btn.disabled = true; btn.textContent = '...'; }

    ajaxFetch('<?= url('ajax/remove-from-cart.php') ?>', {
        method: 'POST',
        body: JSON.stringify({ cart_id: cartId })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            itemEl.style.transition = 'opacity 0.3s ease, max-height 0.3s ease';
            itemEl.style.overflow = 'hidden';
            itemEl.style.opacity = '0';
            itemEl.style.maxHeight = itemEl.offsetHeight + 'px';
            requestAnimationFrame(() => { itemEl.style.maxHeight = '0'; });
            setTimeout(() => {
                itemEl.remove();
                updateCartCount();
                if (typeof showToast === 'function') showToast('Item removed from cart');
                if (document.querySelectorAll('.cart-item').length === 0) {
                    location.reload();
                } else {
                    // Update totals by reloading
                    setTimeout(() => location.reload(), 500);
                }
            }, 320);
        } else {
            if (btn) { btn.disabled = false; btn.textContent = '✕'; }
            if (typeof showToast === 'function') showToast(data.message || 'Could not remove item');
        }
    })
    .catch(() => {
        if (btn) { btn.disabled = false; btn.textContent = '✕'; }
        if (typeof showToast === 'function') showToast('Something went wrong');
    });
}

function updateQty(cartId, change) {
    const qtyDisplay = document.getElementById('qty-' + cartId);
    if (!qtyDisplay) return;
    const currentQty = parseInt(qtyDisplay.textContent);
    const newQty = Math.max(1, currentQty + change);
    if (newQty === currentQty) return;
    
    qtyDisplay.textContent = '...';
    
    ajaxFetch('<?= url('ajax/update-cart.php') ?>', {
        method: 'POST',
        body: JSON.stringify({ cart_id: cartId, quantity: newQty })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            qtyDisplay.textContent = newQty;
            updateCartCount();
            // Reload to update totals
            setTimeout(() => location.reload(), 500);
        } else {
            qtyDisplay.textContent = currentQty;
            if (typeof showToast === 'function') showToast(data.message || 'Could not update');
        }
    })
    .catch(() => {
        qtyDisplay.textContent = currentQty;
        if (typeof showToast === 'function') showToast('Something went wrong');
    });
}
</script>
</body>
</html>