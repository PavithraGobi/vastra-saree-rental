<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

csrfVerifyAjax();

$data = json_decode(file_get_contents('php://input'), true);
$cart_id = (int)($data['cart_id'] ?? 0);
$quantity = (int)($data['quantity'] ?? 1);

if (!$cart_id || $quantity < 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Verify ownership and get product details
$stmt = $pdo->prepare("
    SELECT c.*, s.price_per_day, s.deposit_amount
    FROM cart c
    JOIN sarees s ON c.saree_id = s.id
    WHERE c.id = ? AND c.user_id = ?
");
$stmt->execute([$cart_id, $_SESSION['user_id']]);
$item = $stmt->fetch();

if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Item not found']);
    exit;
}

// Recalculate prices
$new_total = $item['price_per_day'] * $item['total_days'] * $quantity;
$new_deposit = $item['deposit_amount'] * $quantity;

$stmt = $pdo->prepare("
    UPDATE cart 
    SET quantity = ?, total_price = ?, deposit = ? 
    WHERE id = ? AND user_id = ?
");
$stmt->execute([$quantity, $new_total, $new_deposit, $cart_id, $_SESSION['user_id']]);

echo json_encode(['success' => true, 'message' => 'Cart updated']);
?>