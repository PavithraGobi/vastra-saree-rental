<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
require_once '../includes/validation.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

csrfVerifyAjax();

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$code = strtoupper(trim($data['code'] ?? ''));

if ($code === '') {
    echo json_encode(['success' => false, 'message' => 'Enter a coupon code']);
    exit;
}

$cartItems = fetchUserCartItems($pdo, (int)$_SESSION['user_id']);
if (empty($cartItems)) {
    echo json_encode(['success' => false, 'message' => 'Your cart is empty']);
    exit;
}

$totals = calculateCartTotals($cartItems);
$result = calculateCouponDiscount($pdo, $code, $totals['grand_total']);

if (!empty($result['error'])) {
    echo json_encode(['success' => false, 'message' => $result['error']]);
    exit;
}

if ($result['discount'] <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon']);
    exit;
}

echo json_encode([
    'success'    => true,
    'message'    => '🎉 Coupon applied! You save ₹' . number_format($result['discount']),
    'discount'   => $result['discount'],
    'couponId'   => $result['coupon_id'],
    'code'       => $code,
]);
