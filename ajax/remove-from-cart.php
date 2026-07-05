<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
require_once '../includes/cart_helper.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

csrfVerifyAjax();

$data = json_decode(file_get_contents('php://input'), true);
$cart_id = (int)($data['cart_id'] ?? 0);

if (!$cart_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid cart item']);
    exit;
}

// Get cart item details before deleting
$stmt = $pdo->prepare("SELECT saree_id, rental_from, rental_to FROM cart WHERE id = ? AND user_id = ?");
$stmt->execute([$cart_id, $_SESSION['user_id']]);
$item = $stmt->fetch();

if (!$item) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Release lock
releaseLock($pdo, $item['saree_id'], $item['rental_from'], $item['rental_to'], $_SESSION['user_id']);

// Delete the item
$stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
$stmt->execute([$cart_id, $_SESSION['user_id']]);

echo json_encode(['success' => true, 'message' => 'Item removed from cart']);
?>