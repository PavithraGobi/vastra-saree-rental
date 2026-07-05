<?php
/**
 * includes/validation.php
 *
 * This file used to be an entire duplicate copy of checkout.php (full
 * HTML page, its own session_start(), its own require_once chain, and a
 * top-level "MAIN EXECUTION" block that called requireLogin() the moment
 * this file was included).
 *
 * That meant every page that did `require_once 'includes/validation.php'`
 * — register.php, contact.php, newsletter.php, return-request.php,
 * admin/add-product.php, admin/coupons.php, admin/orders.php, and three
 * ajax/ endpoints — silently redirected logged-out visitors straight to
 * login.php before their own page logic ever ran. In particular this
 * made register.php (where a visitor is, by definition, not logged in
 * yet) completely unreachable, and broke the public contact/newsletter
 * forms the same way.
 *
 * None of the functions previously defined in this file
 * (handleDirectCheckout, processCheckout, selectPayment, removeCoupon)
 * were actually called from anywhere else in the codebase — checkout.php
 * has its own independent copies of the logic it needs. So this file is
 * now intentionally left as a safe, empty include: nothing here runs
 * code, starts a session, or redirects. It exists only so the existing
 * `require_once 'includes/validation.php'` lines elsewhere don't need to
 * be touched.
 *
 * If you want input-validation helpers shared across forms in the
 * future, this is a reasonable place to add small, pure functions —
 * just don't put session/auth/redirect logic here, since this file is
 * included from public, pre-login pages.
 */

// ─── SHARED CONSTANTS ───
// admin/orders.php validates status updates against this constant but it
// was never defined anywhere in the original project (not even in this
// file before it was cleaned up) — so changing an order's status from the
// admin panel always fatally errored with "Undefined constant". This is
// the single canonical list of valid rentals.status values, matching the
// ENUM in database/schema.sql.
if (!defined('ALLOWED_RENTAL_STATUSES')) {
    define('ALLOWED_RENTAL_STATUSES', [
        'pending', 'approved', 'confirmed', 'active',
        'return_requested', 'completed', 'cancelled'
    ]);
}

// ─── SHARED CART / CHECKOUT HELPERS ───
// These were previously defined ONLY inside checkout.php as local
// functions, even though ajax/apply-coupon.php and
// ajax/check-availability.php also called them. Since PHP functions
// defined in one script aren't visible to a separately-invoked script,
// both of those AJAX endpoints were fatally erroring ("Call to undefined
// function") on every request. Moving the shared logic here, and having
// checkout.php call this shared copy instead of redeclaring its own,
// fixes both endpoints without duplicating behaviour.

if (!function_exists('fetchUserCartItems')) {
    function fetchUserCartItems($pdo, $user_id) {
        $stmt = $pdo->prepare("
            SELECT c.*, s.name, s.image, s.price_per_day, s.deposit_amount, s.fabric, s.occasion, s.available
            FROM cart c
            JOIN sarees s ON c.saree_id = s.id
            WHERE c.user_id = ?
        ");
        $stmt->execute([$user_id]);
        return $stmt->fetchAll();
    }
}

if (!function_exists('calculateCartTotals')) {
    function calculateCartTotals($items) {
        $rental_total = 0;
        $deposit_total = 0;
        foreach ($items as $item) {
            $rental_total += $item['price_per_day'] * $item['total_days'];
            $deposit_total += $item['deposit_amount'];
        }
        return [
            'rental_total' => $rental_total,
            'deposit_total' => $deposit_total,
            'grand_total' => $rental_total + $deposit_total
        ];
    }
}

if (!function_exists('validateRentalDates')) {
    function validateRentalDates($from, $to) {
        $date1 = new DateTime($from);
        $date2 = new DateTime($to);
        $diff = $date1->diff($date2);
        $days = $diff->days;

        if ($from < date('Y-m-d')) {
            return ['valid' => false, 'message' => 'Start date cannot be in the past', 'days' => 0];
        }
        if ($to < $from) {
            return ['valid' => false, 'message' => 'End date must be after start date', 'days' => 0];
        }
        if ($days < 1) {
            return ['valid' => false, 'message' => 'Minimum rental is 1 day', 'days' => 0];
        }
        return ['valid' => true, 'message' => '', 'days' => $days];
    }
}

if (!function_exists('isSareeBookedForDates')) {
    function isSareeBookedForDates($pdo, $saree_id, $from, $to) {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM rentals
            WHERE saree_id = ?
            AND status IN ('pending', 'confirmed', 'approved', 'active')
            AND (
                (rental_from <= ? AND rental_to >= ?) OR
                (rental_from <= ? AND rental_to >= ?) OR
                (rental_from >= ? AND rental_to <= ?)
            )
        ");
        $stmt->execute([$saree_id, $to, $from, $to, $from, $from, $to]);
        return $stmt->fetchColumn() > 0;
    }
}

if (!function_exists('calculateCouponDiscount')) {
    function calculateCouponDiscount($pdo, $code, $total) {
        if (empty($code)) {
            return ['discount' => 0, 'coupon_id' => null, 'error' => ''];
        }

        $stmt = $pdo->prepare("
            SELECT * FROM coupons
            WHERE code = ?
            AND is_active = 1
            AND valid_from <= CURDATE()
            AND valid_to >= CURDATE()
            AND (usage_limit IS NULL OR used_count < usage_limit)
        ");
        $stmt->execute([$code]);
        $coupon = $stmt->fetch();

        if (!$coupon) {
            return ['discount' => 0, 'coupon_id' => null, 'error' => 'Invalid or expired coupon'];
        }

        if ($total < $coupon['min_order_amount']) {
            return ['discount' => 0, 'coupon_id' => null, 'error' => 'Minimum order amount is ₹' . number_format($coupon['min_order_amount'])];
        }

        $discount = 0;
        if ($coupon['discount_type'] === 'percentage') {
            $discount = ($total * $coupon['discount_value']) / 100;
            if ($coupon['max_discount'] && $discount > $coupon['max_discount']) {
                $discount = $coupon['max_discount'];
            }
        } else {
            $discount = $coupon['discount_value'];
        }

        return ['discount' => $discount, 'coupon_id' => $coupon['id'], 'error' => ''];
    }
}
