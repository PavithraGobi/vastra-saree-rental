<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit;
}

$data   = json_decode(file_get_contents('php://input'), true);
$cartId = (int)($data['cart_id'] ?? 0);

$stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
$stmt->execute([$cartId, $_SESSION['user_id']]);

echo json_encode(['success' => true]);
?>