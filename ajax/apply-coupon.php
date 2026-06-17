<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$data  = json_decode(file_get_contents('php://input'), true);
$code  = strtoupper(trim($data['code'] ?? ''));
$total = (float)($data['total'] ?? 0);

if (!$code) {
    echo json_encode(['success' => false, 'message' => 'Enter a coupon code']);
    exit;
}

// Query uses correct column names matching admin/coupons.php schema
$stmt = $pdo->prepare("
    SELECT * FROM coupons
    WHERE code = ?
    AND is_active = 1
    AND (valid_from IS NULL OR valid_from <= CURDATE())
    AND (valid_to   IS NULL OR valid_to   >= CURDATE())
    AND (usage_limit IS NULL OR used_count < usage_limit)
");
$stmt->execute([$code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon']);
    exit;
}

$minOrder = (float)($coupon['min_order_amount'] ?? 0);
if ($total < $minOrder) {
    echo json_encode([
        'success' => false,
        'message' => 'Minimum order ₹' . number_format($minOrder) . ' required'
    ]);
    exit;
}

// discount_type: 'percentage' or 'fixed'
if ($coupon['discount_type'] === 'percentage') {
    $discount = round($total * $coupon['discount_value'] / 100);
    // Apply max_discount cap if set
    if (!empty($coupon['max_discount'])) {
        $discount = min($discount, (float)$coupon['max_discount']);
    }
} else {
    // fixed
    $discount = min((float)$coupon['discount_value'], $total);
}

$finalTotal = $total - $discount;

echo json_encode([
    'success'    => true,
    'message'    => '🎉 Coupon applied! You save ₹' . number_format($discount),
    'discount'   => $discount,
    'finalTotal' => $finalTotal,
    'couponId'   => $coupon['id'],
    'code'       => $coupon['code']
]);
?>