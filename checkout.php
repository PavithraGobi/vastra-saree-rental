<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
requireLogin();

// Fetch cart items
$stmt = $pdo->prepare("
    SELECT c.*, s.name, s.image, s.price_per_day, s.deposit_amount, s.fabric, s.occasion
    FROM cart c
    JOIN sarees s ON c.saree_id = s.id
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    header('Location: /vastra/cart.php');
    exit;
}

// Totals
$rentalTotal  = 0;
$depositTotal = 0;
foreach ($cartItems as $item) {
    $rentalTotal  += $item['price_per_day'] * $item['total_days'];
    $depositTotal += $item['deposit_amount'];
}
$grandTotal = $rentalTotal + $depositTotal;

// Handle form submission
$success     = false;
$error       = '';
$savedAmount = 0;
$waUrl       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify(); // dies with 403 if token missing/invalid — must run before reading $_POST

    $address    = trim($_POST['address'] ?? '');
    $city       = trim($_POST['city'] ?? '');
    $pincode    = trim($_POST['pincode'] ?? '');
    $payment    = $_POST['payment_method'] ?? '';
    $couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $discount   = (float)($_POST['discount_amount'] ?? 0);
    $userPhone  = trim($_POST['phone'] ?? $_SESSION['phone'] ?? '');

    if (empty($address) || empty($city) || empty($pincode) || empty($payment)) {
        $error = 'Please fill in all fields.';
    } else {
        try {
            $pdo->beginTransaction();

            // Re-validate availability inside transaction (prevents race condition)
            foreach ($cartItems as $item) {
                $avail = $pdo->prepare("
                    SELECT COUNT(*) FROM rentals 
                    WHERE saree_id = ? 
                    AND status IN ('confirmed','active','approved')
                    AND (
                        (rental_from BETWEEN ? AND ?) OR
                        (rental_to BETWEEN ? AND ?) OR
                        (rental_from <= ? AND rental_to >= ?)
                    )
                ");
                $avail->execute([
                    $item['saree_id'],
                    $item['rental_from'], $item['rental_to'],
                    $item['rental_from'], $item['rental_to'],
                    $item['rental_from'], $item['rental_to']
                ]);
                if ($avail->fetchColumn() > 0) {
                    throw new Exception("'{$item['name']}' just got booked by someone else for these dates. Please update your cart.");
                }
            }

            // Validate coupon server side
            $finalDiscount = 0;
            $couponId      = null;
            if ($couponCode) {
                $cs = $pdo->prepare("
                    SELECT * FROM coupons
                    WHERE code = ?
                    AND is_active = 1
                    AND (valid_from IS NULL OR valid_from <= CURDATE())
                    AND (valid_to   IS NULL OR valid_to   >= CURDATE())
                    AND (usage_limit IS NULL OR used_count < usage_limit)
                ");
                $cs->execute([$couponCode]);
                $coupon = $cs->fetch();
                if ($coupon && $grandTotal >= (float)($coupon['min_order_amount'] ?? 0)) {
                    if ($coupon['discount_type'] === 'percentage') {
                        $finalDiscount = round($grandTotal * $coupon['discount_value'] / 100);
                        if (!empty($coupon['max_discount'])) {
                            $finalDiscount = min($finalDiscount, (float)$coupon['max_discount']);
                        }
                    } else {
                        $finalDiscount = min((float)$coupon['discount_value'], $grandTotal);
                    }
                    $couponId = $coupon['id'];
                }
            }

            $finalTotal = $grandTotal - $finalDiscount;

            // Get first saree name for WhatsApp message
            $firstItem = $cartItems[0];
            $sareeNames = array_column($cartItems, 'name');
            $sareeList = count($sareeNames) > 1 
                ? implode(', ', array_slice($sareeNames, 0, 2)) . (count($sareeNames) > 2 ? ' + ' . (count($sareeNames) - 2) . ' more' : '')
                : $sareeNames[0];

            foreach ($cartItems as $item) {
                $itemRental = $item['price_per_day'] * $item['total_days'];
                $itemTotal  = $itemRental + $item['deposit_amount'];

                $stmt = $pdo->prepare("
                    INSERT INTO rentals
                    (user_id, saree_id, rental_from, rental_to, total_days,
                     rental_amount, deposit_amount, total_amount,
                     address, city, pincode, payment_method, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $item['saree_id'],
                    $item['rental_from'],
                    $item['rental_to'],
                    $item['total_days'],
                    $itemRental,
                    $item['deposit_amount'],
                    $itemTotal,
                    $address, $city, $pincode, $payment
                ]);
                if (!isset($orderId)) {
                    $orderId = $pdo->lastInsertId();
                }
            }

            // Increment coupon used count
            if ($couponId) {
                $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?")
                    ->execute([$couponId]);
            }

            // Clear cart
            $pdo->prepare("DELETE FROM cart WHERE user_id = ?")
                ->execute([$_SESSION['user_id']]);

            $pdo->commit();
            $success     = true;
            $savedAmount = $finalDiscount;

            // Send WhatsApp notification
            require_once 'includes/whatsapp.php';
            $waUrl = sendWhatsApp([
                'saree'         => $sareeList,
                'start'         => $firstItem['rental_from'],
                'end'           => $firstItem['rental_to'],
                'total_days'    => $firstItem['total_days'],
                'amount'        => $rentalTotal,
                'deposit'       => $depositTotal,
                'discount'      => $finalDiscount,
                'total_amount'  => $finalTotal,
                'payment_method'=> $payment,
                'address'       => $address,
                'city'          => $city,
                'pincode'       => $pincode,
                'phone'         => $userPhone ?: $_SESSION['phone'] ?? '',
                'name'          => $_SESSION['name'] ?? 'Customer',
                'occasion'      => $firstItem['occasion'] ?? 'Wedding',
                'order_id'      => 'ORD' . time()
            ]);
            $_SESSION['wa_url'] = $waUrl;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Booking failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        .coupon-row {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .coupon-input {
            flex: 1;
            padding: 12px 16px;
            border: 1.5px solid var(--border);
            border-radius: 50px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            outline: none;
            background: var(--cream);
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: border-color 0.3s ease;
        }
        .coupon-input:focus {
            border-color: var(--gold);
        }
        .coupon-btn {
            padding: 12px 24px;
            background: var(--maroon);
            color: #fff;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
        }
        .coupon-btn:hover {
            background: var(--maroon-dark);
            transform: translateY(-1px);
        }
        .coupon-applied {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #F0FFF4;
            border: 1px solid #9AE6B4;
            border-radius: 50px;
            padding: 8px 16px;
            margin-top: 12px;
            font-size: 0.85rem;
            color: #276749;
            font-weight: 600;
        }
        .coupon-remove {
            margin-left: auto;
            cursor: pointer;
            color: #C53030;
            font-size: 1rem;
            background: none;
            border: none;
            font-weight: 700;
        }
        .saved-badge {
            background: #F0FFF4;
            border: 1px solid #9AE6B4;
            border-radius: 12px;
            padding: 10px 16px;
            margin-bottom: 16px;
            color: #276749;
            font-weight: 600;
            font-size: 0.9rem;
            text-align: center;
        }
        .checkout-section {
            padding: 28px;
            border-bottom: 1px solid var(--border);
        }
        .checkout-section:last-of-type {
            border-bottom: none;
        }
        .whatsapp-btn {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: #25D366;
            color: #fff;
            padding: 12px 24px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 16px;
            transition: all 0.3s ease;
        }
        .whatsapp-btn:hover {
            background: #128C7E;
            transform: translateY(-2px);
        }
        .wa-group {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--border);
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<?php if ($success): ?>
<!-- ── ORDER CONFIRMATION ── -->
<div class="modal-backdrop show">
    <div class="modal-box order-confirm">
        <div class="oc-header">
            <div class="oc-check">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6L9 17l-5-5"/></svg>
            </div>
            <h2>Booking Confirmed</h2>
            <div class="oc-order-id">Order ID: <strong>#VST<?= str_pad($orderId, 5, '0', STR_PAD_LEFT) ?></strong></div>
        </div>

        <div class="oc-body">
            <?php if ($savedAmount > 0): ?>
                <div class="oc-saved">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41 0-.55-.23-1.06-.59-1.42z"/></svg>
                    You saved ₹<?= number_format($savedAmount) ?> with your coupon
                </div>
            <?php endif; ?>

            <div class="oc-section-label">Order Summary</div>
            <?php foreach ($cartItems as $item): ?>
                <div class="oc-item-row">
                    <div>
                        <div class="oc-item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="oc-item-dates">
                            <?= date('d M', strtotime($item['rental_from'])) ?> — <?= date('d M Y', strtotime($item['rental_to'])) ?>
                            · <?= $item['total_days'] ?> day<?= $item['total_days'] > 1 ? 's' : '' ?>
                        </div>
                    </div>
                    <div class="oc-item-amount">₹<?= number_format(($item['price_per_day'] * $item['total_days']) + $item['deposit_amount']) ?></div>
                </div>
            <?php endforeach; ?>

            <div class="oc-divider"></div>
            <div class="oc-total-row">
                <span>Total Paid</span>
                <span>₹<?= number_format($finalTotal) ?></span>
            </div>

            <div class="oc-delivery">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                <div>
                    Delivering to <strong><?= htmlspecialchars($city) ?> - <?= htmlspecialchars($pincode) ?></strong><br>
                    Payment via <?= htmlspecialchars(strtoupper($payment)) ?> · We'll deliver before your rental start date.
                </div>
            </div>

            <div class="oc-actions">
                <a href="/vastra/my-rentals.php" class="btn btn-primary">View My Rentals</a>
                <a href="/vastra/browse.php" class="btn btn-outline">Continue Shopping</a>
            </div>

            <?php if ($waUrl): ?>
                <div class="oc-wa-link">
                    <a href="<?= htmlspecialchars($waUrl) ?>" target="_blank">Get this confirmation on WhatsApp →</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php else: ?>

<div class="page-banner">
    <h1>Checkout</h1>
    <p>Complete your booking</p>
</div>

<div class="checkout-wrap">

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="checkout-layout">

        <!-- ── LEFT: FORM ── -->
        <div class="checkout-form-panel">
            <form method="POST" id="checkoutForm">
                <?php csrfField(); ?>

                <!-- Delivery Address -->
                <div class="checkout-section">
                    <h3 class="checkout-section-title">📦 Delivery Address</h3>
                    <div class="form-group">
                        <label>Full Address</label>
                        <textarea name="address" rows="3"
                                  placeholder="House No., Street, Area..."><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>City</label>
                            <input type="text" name="city"
                                   placeholder="City"
                                   value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>Pincode</label>
                            <input type="text" name="pincode"
                                   placeholder="6-digit pincode"
                                   maxlength="6"
                                   value="<?= htmlspecialchars($_POST['pincode'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- Phone Number for WhatsApp -->
                <div class="checkout-section">
                    <h3 class="checkout-section-title">📱 WhatsApp Updates</h3>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" 
                               placeholder="Enter your WhatsApp number (with country code)"
                               value="<?= htmlspecialchars($_POST['phone'] ?? $_SESSION['phone'] ?? '') ?>">
                        <small style="color:var(--light-text); display:block; margin-top:5px;">
                            We'll send your booking confirmation and tracking updates here
                        </small>
                    </div>
                </div>

                <!-- Coupon -->
                <div class="checkout-section">
                    <h3 class="checkout-section-title">🎟️ Have a Coupon?</h3>
                    <div class="coupon-row">
                        <input type="text"
                               id="couponInput"
                               class="coupon-input"
                               placeholder="Enter coupon code (e.g. VASTRA10)"
                               oninput="this.value = this.value.toUpperCase()">
                        <button type="button" class="coupon-btn" onclick="applyCoupon()">
                            Apply
                        </button>
                    </div>
                    <div id="couponMsg" style="margin-top:10px; font-size:0.85rem;"></div>
                    <div id="couponAppliedBadge" style="display:none;" class="coupon-applied">
                        <span>🎟️</span>
                        <span id="couponAppliedText"></span>
                        <button type="button" class="coupon-remove" onclick="removeCoupon()" title="Remove">✕</button>
                    </div>
                    <!-- Hidden fields -->
                    <input type="hidden" name="coupon_code"     id="couponCode"     value="">
                    <input type="hidden" name="discount_amount" id="discountAmount" value="0">
                </div>

                <!-- Payment -->
                <div class="checkout-section">
                    <h3 class="checkout-section-title">💳 Payment Method</h3>
                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="UPI" checked>
                            <div class="payment-card">
                                <div class="payment-icon">📱</div>
                                <div>
                                    <div class="payment-name">UPI</div>
                                    <div class="payment-desc">GPay, PhonePe, Paytm</div>
                                </div>
                            </div>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Card">
                            <div class="payment-card">
                                <div class="payment-icon">💳</div>
                                <div>
                                    <div class="payment-name">Card</div>
                                    <div class="payment-desc">Debit / Credit Card</div>
                                </div>
                            </div>
                        </label>
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="COD">
                            <div class="payment-card">
                                <div class="payment-icon">💵</div>
                                <div>
                                    <div class="payment-name">Cash on Delivery</div>
                                    <div class="payment-desc">Pay when delivered</div>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Submit -->
                <div style="padding:24px;">
                    <button type="submit" id="confirmBtn" class="btn btn-primary btn-lg" style="width:100%;">
                        🔒 Confirm Booking — ₹<?= number_format($grandTotal) ?>
                    </button>
                </div>

            </form>
        </div>

        <!-- ── RIGHT: ORDER SUMMARY ── -->
        <div class="summary-panel">
            <h3>Order Summary</h3>

            <?php foreach ($cartItems as $item):
                $img = $item['image'];
                $src = str_starts_with($img, 'http') ? $img : '/vastra/uploads/sarees/' . $img;
            ?>
                <div class="checkout-item">
                    <img src="<?= htmlspecialchars($src) ?>"
                         alt="<?= htmlspecialchars($item['name']) ?>"
                         style="width:56px;height:64px;object-fit:cover;border-radius:8px;flex-shrink:0;"
                         onerror="this.style.display='none'">
                    <div class="checkout-item-info">
                        <div class="checkout-item-name"><?= htmlspecialchars($item['name']) ?></div>
                        <div class="checkout-item-days">
                            <?= $item['total_days'] ?> day<?= $item['total_days'] > 1 ? 's' : '' ?>
                            • <?= htmlspecialchars($item['occasion']) ?>
                        </div>
                    </div>
                    <div class="checkout-item-price">
                        ₹<?= number_format(($item['price_per_day'] * $item['total_days']) + $item['deposit_amount']) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="summary-divider"></div>

            <div class="summary-row">
                <span>Rental Total</span>
                <span>₹<?= number_format($rentalTotal) ?></span>
            </div>
            <div class="summary-row">
                <span>Refundable Deposit</span>
                <span>₹<?= number_format($depositTotal) ?></span>
            </div>
            <div class="summary-row" id="discountRow" style="display:none; color:#276749; font-weight:600;">
                <span>🎟️ Coupon Discount</span>
                <span id="discountVal">−₹0</span>
            </div>
            <div class="summary-row total">
                <span>Total Payable</span>
                <span id="finalTotalVal">₹<?= number_format($grandTotal) ?></span>
            </div>

            <div class="deposit-info" style="margin-top:16px;">
                🔒 ₹<?= number_format($depositTotal) ?> deposit refunded after safe return.
            </div>

            <!-- Available Coupons hint -->
            <div style="margin-top:16px; padding:12px; background:var(--cream); border-radius:var(--radius); font-size:0.78rem; color:var(--light-text);">
                <div style="font-weight:600; color:var(--charcoal); margin-bottom:6px;">Available Coupons:</div>
                <div style="display:flex; flex-direction:column; gap:4px;">
                    <span>🎟️ <strong>VASTRA10</strong> — 10% off on min ₹500</span>
                    <span>🎟️ <strong>FLAT200</strong> — ₹200 off on min ₹1000</span>
                    <span>🎟️ <strong>NEWUSER</strong> — 15% off (new users)</span>
                </div>
            </div>
        </div>

    </div>
</div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script src="/vastra/js/main.js"></script>
<script>
const grandTotal = <?= $grandTotal ?>;
let appliedDiscount = 0;

async function applyCoupon() {
    const code = document.getElementById('couponInput').value.trim();
    const msg  = document.getElementById('couponMsg');

    if (!code) {
        msg.innerHTML = '<span style="color:#e53e3e">⚠️ Enter a coupon code</span>';
        return;
    }

    // Disable button while loading
    const btn = document.querySelector('.coupon-btn');
    btn.textContent = 'Applying...';
    btn.disabled = true;

    try {
        const res  = await fetch('/vastra/ajax/apply-coupon.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ code, total: grandTotal })
        });
        const data = await res.json();

        if (data.success) {
            appliedDiscount = data.discount;

            // Show applied badge
            document.getElementById('couponAppliedText').textContent =
                code + ' applied — You save ₹' + data.discount.toLocaleString('en-IN');
            document.getElementById('couponAppliedBadge').style.display = 'flex';

            // Hide input row, clear message
            document.querySelector('.coupon-row').style.display = 'none';
            msg.innerHTML = '';

            // Set hidden fields
            document.getElementById('couponCode').value     = code;
            document.getElementById('discountAmount').value = data.discount;

            // Update summary
            document.getElementById('discountRow').style.display = 'flex';
            document.getElementById('discountVal').textContent   = '−₹' + data.discount.toLocaleString('en-IN');
            document.getElementById('finalTotalVal').textContent = '₹' + data.finalTotal.toLocaleString('en-IN');
            document.getElementById('confirmBtn').textContent    =
                '🔒 Confirm Booking — ₹' + data.finalTotal.toLocaleString('en-IN');

            showToast('Coupon applied! 🎉');
        } else {
            msg.innerHTML = '<span style="color:#e53e3e">⚠️ ' + data.message + '</span>';
        }
    } catch(e) {
        msg.innerHTML = '<span style="color:#e53e3e">⚠️ Something went wrong. Try again.</span>';
    }

    btn.textContent = 'Apply';
    btn.disabled = false;
}

function removeCoupon() {
    appliedDiscount = 0;

    // Reset hidden fields
    document.getElementById('couponCode').value     = '';
    document.getElementById('discountAmount').value = '0';
    document.getElementById('couponInput').value    = '';

    // Hide badge, show input
    document.getElementById('couponAppliedBadge').style.display = 'none';
    document.querySelector('.coupon-row').style.display = 'flex';
    document.getElementById('couponMsg').innerHTML = '';

    // Reset summary
    document.getElementById('discountRow').style.display = 'none';
    document.getElementById('finalTotalVal').textContent =
        '₹' + grandTotal.toLocaleString('en-IN');
    document.getElementById('confirmBtn').textContent =
        '🔒 Confirm Booking — ₹' + grandTotal.toLocaleString('en-IN');

    showToast('Coupon removed');
}

// Enter key on coupon input
document.getElementById('couponInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); applyCoupon(); }
});
</script>
</body>
</html>