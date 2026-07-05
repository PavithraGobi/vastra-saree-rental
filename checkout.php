<?php
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/csrf.php';
require_once 'includes/validation.php';
require_once 'includes/whatsapp.php';
requireLogin();

$directSareeId   = (int)($_GET['saree_id'] ?? $_POST['direct_saree_id'] ?? 0);
$directFrom      = trim($_GET['from'] ?? $_POST['direct_from'] ?? '');
$directTo        = trim($_GET['to'] ?? $_POST['direct_to'] ?? '');
$directCheckout  = false;
$directItem      = null;

if ($directSareeId && $directFrom && $directTo) {
    $stmt = $pdo->prepare(
        "SELECT id, name, image, price_per_day, deposit_amount, fabric, occasion, available
         FROM sarees
         WHERE id = ? AND available = 1"
    );
    $stmt->execute([$directSareeId]);
    $directSaree = $stmt->fetch();

    if ($directSaree) {
        $dateCheck = validateRentalDates($directFrom, $directTo);
        if ($dateCheck['valid']) {
            $directCheckout = true;
            $directItem = [
                'id'             => 0,
                'saree_id'       => $directSaree['id'],
                'name'           => $directSaree['name'],
                'image'          => $directSaree['image'],
                'price_per_day'  => $directSaree['price_per_day'],
                'deposit_amount' => $directSaree['deposit_amount'],
                'fabric'         => $directSaree['fabric'],
                'occasion'       => $directSaree['occasion'],
                'rental_from'    => $directFrom,
                'rental_to'      => $directTo,
                'total_days'     => $dateCheck['days'],
                'available'      => $directSaree['available'],
            ];
        }
    }
}

if ($directCheckout) {
    $cartItems = [$directItem];
} else {
    $cartItems = fetchUserCartItems($pdo, (int)$_SESSION['user_id']);
}

if (empty($cartItems)) {
    header('Location: ' . url('cart.php'));
    exit;
}

$totals       = calculateCartTotals($cartItems);
$rentalTotal  = $totals['rental_total'];
$depositTotal = $totals['deposit_total'];
$grandTotal   = $totals['grand_total'];

$success     = false;
$error       = '';
$savedAmount = 0;
$waUrl       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();

    $address    = trim($_POST['address'] ?? '');
    $city       = trim($_POST['city'] ?? '');
    $pincode    = trim($_POST['pincode'] ?? '');
    $payment    = $_POST['payment_method'] ?? '';
    $couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $userPhone  = trim($_POST['phone'] ?? $_SESSION['phone'] ?? '');

    $allowedPaymentMethods = ['UPI', 'Card', 'COD'];
    $missingFields = [];
    if ($address === '') {
        $missingFields[] = 'address';
    }
    if ($city === '') {
        $missingFields[] = 'city';
    }
    if ($pincode === '') {
        $missingFields[] = 'pincode';
    }
    if ($payment === '') {
        $missingFields[] = 'payment method';
    }

    if (!empty($missingFields)) {
        $error = 'Please fill in the following field' . (count($missingFields) > 1 ? 's' : '') . ': ' . implode(', ', $missingFields) . '.';
    } elseif (!in_array($payment, $allowedPaymentMethods, true)) {
        $error = 'Invalid payment method selected.';
    } else {
        try {
            $pdo->beginTransaction();

            $checkoutItems = $directCheckout && is_array($directItem) ? [$directItem] : fetchUserCartItems($pdo, (int)$_SESSION['user_id']);
            if (empty($checkoutItems)) {
                throw new Exception('Your cart is empty.');
            }

            $totals       = calculateCartTotals($checkoutItems);
            $rentalTotal  = $totals['rental_total'];
            $depositTotal = $totals['deposit_total'];
            $grandTotal   = $totals['grand_total'];

            foreach ($checkoutItems as $item) {
                if (!(int)$item['available']) {
                    throw new Exception("'{$item['name']}' is no longer available. Please update your cart.");
                }

                $dateCheck = validateRentalDates($item['rental_from'], $item['rental_to']);
                if (!$dateCheck['valid']) {
                    throw new Exception("'{$item['name']}': {$dateCheck['message']}");
                }

                $lockStmt = $pdo->prepare("SELECT id FROM sarees WHERE id = ? AND available = 1 FOR UPDATE");
                $lockStmt->execute([(int)$item['saree_id']]);

                if (!$lockStmt->fetch()) {
                    throw new Exception("'{$item['name']}' is no longer available. Please update your cart.");
                }

                if (isSareeBookedForDates($pdo, (int)$item['saree_id'], $item['rental_from'], $item['rental_to'])) {
                    throw new Exception("'{$item['name']}' just got booked by someone else for these dates. Please update your cart.");
                }
            }

            $couponResult  = calculateCouponDiscount($pdo, $couponCode, $grandTotal);
            if ($couponCode !== '' && !empty($couponResult['error'])) {
                throw new Exception($couponResult['error']);
            }
            $finalDiscount = $couponResult['discount'];
            $couponId      = $couponResult['coupon_id'];
            $finalTotal    = $grandTotal - $finalDiscount;

            $firstItem = $checkoutItems[0];
            $sareeNames = array_column($checkoutItems, 'name');
            $sareeList = count($sareeNames) > 1 
                ? implode(', ', array_slice($sareeNames, 0, 2)) . (count($sareeNames) > 2 ? ' + ' . (count($sareeNames) - 2) . ' more' : '')
                : $sareeNames[0];

            // Discount applies once per order; attribute it to the first
            // item's row so the order total (sum of rows) still matches
            // what the customer was actually charged.
            $itemCount = count($checkoutItems);
            $isFirstItem = true;

            foreach ($checkoutItems as $item) {
                $itemRental      = $item['price_per_day'] * $item['total_days'];
                $itemDeposit     = (float)$item['deposit_amount'];
                $itemTotal       = $itemRental + $itemDeposit;
                $itemDiscount    = $isFirstItem ? $finalDiscount : 0;

                // 'bookings' is the real, underlying table in the live
                // database. 'rentals' is a VIEW on top of bookings (built
                // by the original developer to expose total_amount/
                // deposit_amount under the aliases total_price/deposit for
                // some older code) — you cannot reliably INSERT into it.
                // Every page that reads orders (my-rentals, admin/orders,
                // admin/dashboard, order-tracking, return-request, receipt)
                // queries through the 'rentals' view, which always reflects
                // whatever is written here to 'bookings'.
                $stmt = $pdo->prepare("
                    INSERT INTO bookings
                    (user_id, saree_id, rental_from, rental_to, total_days,
                     total_amount, deposit_amount, discount_amount, coupon_id,
                     payment_method, address, city, pincode, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $item['saree_id'],
                    $item['rental_from'],
                    $item['rental_to'],
                    $item['total_days'],
                    $itemTotal - $itemDiscount, // total_amount after discount
                    $itemDeposit,
                    $itemDiscount,
                    $couponId,
                    $payment ?: 'COD',
                    $address,
                    $city,
                    $pincode
                ]);
                if (!isset($orderId)) {
                    $orderId = $pdo->lastInsertId();
                }
                $isFirstItem = false;
            }

            if ($couponId) {
                $couponUpdate = $pdo->prepare(
                    "UPDATE coupons SET used_count = used_count + 1 WHERE id = ? AND (usage_limit IS NULL OR used_count < usage_limit)"
                );
                $couponUpdate->execute([$couponId]);
                if ($couponUpdate->rowCount() === 0) {
                    throw new Exception('Coupon is no longer valid. Please try another one.');
                }
            }

            if (!$directCheckout) {
                $pdo->prepare("DELETE FROM cart WHERE user_id = ?")
                    ->execute([$_SESSION['user_id']]);
            }

            $pdo->commit();

            // Order confirmation email — best-effort only. A failure here
            // (no local mail server configured, etc.) must never block the
            // checkout: the booking is already committed to the DB above.
            try {
                $userStmt = $pdo->prepare("SELECT name, email FROM users WHERE id = ?");
                $userStmt->execute([$_SESSION['user_id']]);
                $orderUser = $userStmt->fetch();

                if ($orderUser && !empty($orderUser['email'])) {
                    $orderNoDisplay = 'VTR-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
                    $emailBody = "Hi {$orderUser['name']},\n\n"
                        . "Thank you for your order at " . SITE_NAME . "!\n\n"
                        . "Order: {$orderNoDisplay}\n"
                        . "Item(s): {$sareeList}\n"
                        . "Total Paid: Rs. " . number_format($finalTotal) . "\n"
                        . "Payment Method: " . ($payment ?: 'COD') . "\n"
                        . "Delivery Address: {$address}, {$city} - {$pincode}\n\n"
                        . "You can track your order anytime from 'My Orders' on the site.\n\n"
                        . "Need help? Contact us at " . SUPPORT_EMAIL . " or " . SUPPORT_PHONE_DISPLAY . ".\n\n"
                        . "Thank you for choosing " . SITE_NAME . "!";

                    sendSecureMail($orderUser['email'], "Order Confirmed - {$orderNoDisplay}", $emailBody);
                }
            } catch (\Throwable $mailErr) {
                error_log('checkout.php: order confirmation email failed — ' . $mailErr->getMessage());
            }

            header('Location: ' . url('receipt.php?id=' . urlencode($orderId)));
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Booking failed: ' . $e->getMessage();
            error_log('CHECKOUT EXCEPTION: ' . $e->getMessage());
        }
    }
}

// fetchUserCartItems(), calculateCartTotals(), validateRentalDates(),
// isSareeBookedForDates(), and calculateCouponDiscount() now live in
// includes/validation.php (required at the top of this file) so that
// ajax/apply-coupon.php and ajax/check-availability.php can use the same
// logic instead of duplicating it (they previously called these names
// without any definition in scope, which was a fatal error).
?>
<!-- HTML remains the same as your original -->
<!DOCTYPE html>
<html lang="en">
<!-- ... rest of your HTML ... -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout — VASTRA™</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'DM Sans', sans-serif;
            background: #FAFAFA;
            color: #1A1A1A;
        }
        
        .checkout-page {
            max-width: 1100px;
            margin: 0 auto;
            padding: 32px 24px 60px;
        }
        
        /* ── BREADCRUMB ── */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #8A7A6A;
            margin-bottom: 20px;
        }
        .breadcrumb a {
            color: #6B1F2A;
            text-decoration: none;
        }
        .breadcrumb a:hover {
            color: #C9A84C;
        }
        .breadcrumb .sep {
            color: #C9A84C;
        }
        
        /* ── HEADER ── */
        .checkout-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .checkout-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            color: #1A1A1A;
        }
        .checkout-header p {
            font-size: 14px;
            color: #8A7A6A;
        }
        
        /* ── LAYOUT ── */
        .checkout-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 32px;
            align-items: start;
        }
        
        /* ── FORM ── */
        .checkout-form {
            background: #fff;
            border: 1px solid #EDE5DB;
            border-radius: 12px;
            overflow: hidden;
        }
        .form-section {
            padding: 24px 28px;
            border-bottom: 1px solid #EDE5DB;
        }
        .form-section:last-child {
            border-bottom: none;
        }
        .form-section-title {
            font-size: 15px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 16px;
        }
        
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #4A3A2A;
            margin-bottom: 4px;
        }
        .form-group label .required {
            color: #DC2626;
        }
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px 14px;
            border: 1.5px solid #E8E2DA;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            background: #FAF8F5;
            color: #1A1A1A;
            transition: all 0.2s;
            outline: none;
        }
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #C9A84C;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.08);
        }
        .form-group textarea {
            resize: vertical;
            min-height: 70px;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        
        /* ── PAYMENT ── */
        .payment-option {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            border: 1.5px solid #E8E2DA;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            background: #fff;
        }
        .payment-option:hover {
            border-color: #C9A84C;
        }
        .payment-option input[type="radio"] {
            accent-color: #6B1F2A;
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }
        .payment-option .icon {
            font-size: 20px;
        }
        .payment-option .name {
            font-weight: 600;
            font-size: 13px;
            color: #1A1A1A;
        }
        .payment-option .desc {
            font-size: 11px;
            color: #8A7A6A;
        }
        .payment-option.selected {
            border-color: #6B1F2A;
            background: #FAF8F5;
        }
        
        /* ── COUPON SECTION ── */
        .coupon-section {
            padding: 16px 28px;
            border-bottom: 1px solid #EDE5DB;
            background: #FAF8F5;
        }
        .coupon-section-title {
            font-size: 13px;
            font-weight: 600;
            color: #1A1A1A;
            margin-bottom: 10px;
        }
        .coupon-row {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        .coupon-input {
            flex: 1;
            padding: 10px 14px;
            border: 1.5px solid #E8E2DA;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 13px;
            background: #fff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            outline: none;
            transition: all 0.2s;
            min-width: 0;
        }
        .coupon-input:focus {
            border-color: #C9A84C;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.08);
        }
        .coupon-input::placeholder {
            text-transform: none;
            color: #B0947A;
            font-size: 12px;
        }
        .coupon-btn {
            padding: 10px 20px;
            background: #6B1F2A;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
            font-family: 'DM Sans', sans-serif;
        }
        .coupon-btn:hover {
            background: #4A1520;
        }
        .coupon-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .coupon-applied {
            display: none;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background: #F0FDF4;
            border: 1px solid #86EFAC;
            border-radius: 8px;
            margin-top: 10px;
            font-size: 13px;
            color: #166534;
        }
        .coupon-applied.show {
            display: flex;
        }
        .coupon-applied .code {
            font-weight: 700;
            background: #DCFCE7;
            padding: 2px 10px;
            border-radius: 4px;
        }
        .coupon-remove {
            margin-left: auto;
            background: none;
            border: none;
            color: #DC2626;
            cursor: pointer;
            font-size: 16px;
            font-weight: 700;
            padding: 0 4px;
        }
        .coupon-remove:hover {
            color: #991B1B;
        }
        .coupon-msg {
            font-size: 12px;
            margin-top: 6px;
            min-height: 18px;
        }
        .coupon-msg.error {
            color: #DC2626;
        }
        .coupon-msg.success {
            color: #166534;
        }
        
        /* ── SUMMARY ── */
        .summary-panel {
            background: #FAF8F5;
            border: 1px solid #EDE5DB;
            border-radius: 12px;
            padding: 24px;
            position: sticky;
            top: 100px;
        }
        .summary-panel h3 {
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            color: #1A1A1A;
            margin-bottom: 16px;
        }
        .summary-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #EDE5DB;
            font-size: 14px;
        }
        .summary-item .info {
            color: #4A3A2A;
        }
        .summary-item .price {
            font-weight: 600;
            color: #6B1F2A;
        }
        .summary-divider {
            height: 1px;
            background: #EDE5DB;
            margin: 12px 0;
        }
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            font-size: 14px;
            color: #4A3A2A;
        }
        .summary-row.discount {
            color: #166534;
            font-weight: 600;
        }
        .summary-row.total {
            font-weight: 700;
            font-size: 18px;
            color: #6B1F2A;
            border-top: 1.5px solid #EDE5DB;
            padding-top: 12px;
            margin-top: 4px;
        }
        .deposit-note {
            font-size: 12px;
            color: #166534;
            margin-top: 8px;
            padding: 8px 12px;
            background: #F0FDF4;
            border-radius: 6px;
            border: 1px solid #86EFAC;
        }
        
        /* ── PLACE ORDER ── */
        .btn-place {
            width: 100%;
            padding: 14px;
            background: #6B1F2A;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            font-family: 'DM Sans', sans-serif;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 12px;
        }
        .btn-place:hover {
            background: #4A1520;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(107,31,42,0.15);
        }
        .btn-place:disabled {
            opacity: 0.6;
            cursor: wait;
        }
        
        /* ── RESPONSIVE ── */
        @media (max-width: 992px) {
            .checkout-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }
            .summary-panel {
                position: static;
            }
        }
        
        @media (max-width: 768px) {
            .checkout-page {
                padding: 20px 16px 40px;
            }
            .checkout-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            .checkout-header h1 {
                font-size: 22px;
            }
            .form-row {
                grid-template-columns: 1fr;
            }
            .form-section {
                padding: 18px 16px;
            }
            .coupon-section {
                padding: 14px 16px;
            }
            .coupon-row {
                flex-direction: column;
            }
            .coupon-btn {
                width: 100%;
            }
        }
        
        @media (max-width: 480px) {
            .checkout-page {
                padding: 16px 12px 32px;
            }
            .form-section {
                padding: 14px 12px;
            }
            .summary-panel {
                padding: 16px;
            }
            .payment-option {
                padding: 10px 12px;
                flex-wrap: wrap;
                gap: 6px;
            }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="checkout-page">

    <!-- ─── BREADCRUMB ─── -->
    <div class="breadcrumb">
        <a href="<?= url("index.php") ?>">Home</a>
        <span class="sep">›</span>
        <a href="<?= url("cart.php") ?>">Cart</a>
        <span class="sep">›</span>
        <span>Checkout</span>
    </div>

    <!-- ─── HEADER ─── -->
    <div class="checkout-header">
        <div>
            <h1>Checkout</h1>
            <p>Complete your booking</p>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div style="margin-bottom:16px; padding:12px 16px; background:#FEF2F2; border:1px solid #FCA5A5; border-radius:8px; color:#DC2626; font-size:13px;">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="checkout-grid">

        <!-- ─── LEFT: FORM ─── -->
        <div class="checkout-form">

            <form method="POST" id="checkoutForm">
                <?php csrfField(); ?>
                <input type="hidden" name="direct_saree_id" value="<?= $directSareeId ?>">
                <input type="hidden" name="direct_from" value="<?= htmlspecialchars($directFrom) ?>">
                <input type="hidden" name="direct_to" value="<?= htmlspecialchars($directTo) ?>">

                <!-- ─── SHIPPING DETAILS ─── -->
                <div class="form-section">
                    <h3 class="form-section-title">📦 Shipping Details</h3>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" placeholder="Your WhatsApp number" value="<?= htmlspecialchars($_POST['phone'] ?? $_SESSION['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Address <span class="required">*</span></label>
                        <textarea name="address" rows="3" placeholder="House No., Street, Area..." required><?= htmlspecialchars($_POST['address'] ?? '') ?></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>City <span class="required">*</span></label>
                            <input type="text" name="city" placeholder="City" required value="<?= htmlspecialchars($_POST['city'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label>State</label>
                            <input type="text" name="state" placeholder="State" value="<?= htmlspecialchars($_POST['state'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Pincode <span class="required">*</span></label>
                        <input type="text" name="pincode" placeholder="6-digit pincode" maxlength="6" pattern="[0-9]{6}" required value="<?= htmlspecialchars($_POST['pincode'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Order notes (optional)</label>
                        <textarea name="notes" rows="2" placeholder="Any special instructions..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                    </div>
                </div>
                 <!-- ─── COUPON ─── -->
                <div class="coupon-section">
                    <div class="coupon-section-title">🎟️ Coupon</div>
                    <div class="coupon-row" id="couponRow">
                        <input type="text" id="couponInput" class="coupon-input" placeholder="Enter code (e.g. VASTRA10)" oninput="this.value=this.value.toUpperCase()">
                        <button type="button" class="coupon-btn" id="couponApplyBtn" onclick="applyCoupon()">Apply</button>
                    </div>
                    <div class="coupon-msg" id="couponMsg"></div>
                    <div class="coupon-applied" id="couponBadge">
                        <span>✅</span>
                        <span>Coupon <span class="code" id="couponCodeDisplay">VASTRA10</span> applied!</span>
                        <span style="font-weight:600; color:#166534;" id="couponSaveDisplay">-₹0</span>
                        <button type="button" class="coupon-remove" onclick="removeCoupon()">✕</button>
                    </div>
                    <input type="hidden" name="coupon_code" id="couponCode" value="">
                    <input type="hidden" name="discount_amount" id="discountAmount" value="0">
                </div>

                <!-- ─── PAYMENT ─── -->
                <div class="form-section">
                    <h3 class="form-section-title">💳 Payment</h3>
                    
                    <div class="payment-option selected" onclick="selectPayment(this)">
                        <input type="radio" name="payment_method" value="COD" checked>
                        <span class="icon">💵</span>
                        <div>
                            <div class="name">Cash on Delivery</div>
                            <div class="desc">Pay (with deposit) when your order arrives. No advance payment.</div>
                        </div>
                    </div>

                    <div style="margin-top:10px; padding:10px 14px; background:#F5F0EA; border-radius:6px; font-size:12px; color:#8A7A6A;">
                        💳 Online payment gateway coming soon.
                    </div>
                </div>

          

                <!-- ─── PLACE ORDER ─── -->
                <div style="padding:20px 28px 28px;">
                    <button type="submit" class="btn-place" id="placeBtn">
                        Place Order
                    </button>
                </div>

            </form>
        </div>

        <!-- ─── RIGHT: ORDER SUMMARY ─── -->
        <div class="summary-panel">
            <h3>Order Summary</h3>

            <?php foreach ($cartItems as $item): ?>
                <div class="summary-item">
                    <span class="info"><?= htmlspecialchars($item['name']) ?> <span style="color:#8A7A6A; font-size:12px;">1 × <?= $item['total_days'] ?>d</span></span>
                    <span class="price">₹<?= number_format($item['price_per_day'] * $item['total_days']) ?></span>
                </div>
            <?php endforeach; ?>

            <div class="summary-divider"></div>

            <div class="summary-row">
                <span>Subtotal</span>
                <span>₹<span id="summarySubtotal"><?= number_format($rentalTotal) ?></span></span>
            </div>
            <div class="summary-row">
                <span>Deposit (refundable)</span>
                <span>₹<?= number_format($depositTotal) ?></span>
            </div>
            <div class="summary-row" id="discountRow" style="display:none;">
                <span>🎟️ Coupon Discount</span>
                <span id="discountVal">-₹0</span>
            </div>
            <div class="summary-row">
                <span>Delivery</span>
                <span>FREE</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span>₹<span id="finalTotal"><?= number_format($grandTotal) ?></span></span>
            </div>

            <div class="deposit-note">
                🔒 ₹<?= number_format($depositTotal) ?> deposit refunded after safe return
            </div>
        </div>

    </div>
</div>

<?php include 'includes/footer.php'; ?>
<div id="toast"></div>
<script>const SITE_URL = '<?= SITE_URL ?>';</script>
<script src="<?= url('js/main.js') ?>"></script>
<script>
const grandTotal = <?= $grandTotal ?>;
const depositTotal = <?= $depositTotal ?>;

function selectPayment(el) {
    document.querySelectorAll('.payment-option').forEach(o => o.classList.remove('selected'));
    el.classList.add('selected');
    el.querySelector('input[type="radio"]').checked = true;
}

async function applyCoupon() {
    const code = document.getElementById('couponInput').value.trim();
    const msg = document.getElementById('couponMsg');

    if (!code) {
        msg.textContent = 'Please enter a coupon code';
        msg.className = 'coupon-msg error';
        return;
    }

    const btn = document.getElementById('couponApplyBtn');
    btn.textContent = 'Applying...';
    btn.disabled = true;
    msg.textContent = '';
    msg.className = 'coupon-msg';

    try {
        const res = await ajaxFetch('<?= url('ajax/apply-coupon.php') ?>', {
            method: 'POST',
            body: JSON.stringify({ code })
        });
        const data = await res.json();

        if (data.success) {
            const discount = data.discount;
            const finalTotal = grandTotal - discount;

            // Show badge
            document.getElementById('couponCodeDisplay').textContent = code;
            document.getElementById('couponSaveDisplay').textContent = '-₹' + discount.toLocaleString('en-IN');
            document.getElementById('couponBadge').classList.add('show');
            document.getElementById('couponRow').style.display = 'none';
            msg.textContent = '✅ Coupon applied successfully!';
            msg.className = 'coupon-msg success';

            // Update hidden fields
            document.getElementById('couponCode').value = code;
            document.getElementById('discountAmount').value = discount;

            // Update summary
            document.getElementById('discountRow').style.display = 'flex';
            document.getElementById('discountVal').textContent = '-₹' + discount.toLocaleString('en-IN');
            document.getElementById('finalTotal').textContent = finalTotal.toLocaleString('en-IN');

            showToast('🎉 Coupon applied! You saved ₹' + discount.toLocaleString('en-IN'));
        } else {
            msg.textContent = data.message || 'Invalid coupon code';
            msg.className = 'coupon-msg error';
        }
    } catch (e) {
        msg.textContent = 'Something went wrong. Please try again.';
        msg.className = 'coupon-msg error';
    }

    btn.textContent = 'Apply';
    btn.disabled = false;
}

function removeCoupon() {
    document.getElementById('couponBadge').classList.remove('show');
    document.getElementById('couponRow').style.display = 'flex';
    document.getElementById('couponInput').value = '';
    document.getElementById('couponCode').value = '';
    document.getElementById('discountAmount').value = '0';
    document.getElementById('couponMsg').textContent = '';
    document.getElementById('couponMsg').className = 'coupon-msg';

    document.getElementById('discountRow').style.display = 'none';
    document.getElementById('finalTotal').textContent = grandTotal.toLocaleString('en-IN');

    showToast('Coupon removed');
}

document.getElementById('couponInput').addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        applyCoupon();
    }
});

document.getElementById('checkoutForm').addEventListener('submit', function() {
    const btn = document.getElementById('placeBtn');
    btn.textContent = '⏳ Placing Order...';
    btn.disabled = true;
});
</script>
</body>
</html>