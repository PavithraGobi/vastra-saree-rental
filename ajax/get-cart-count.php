<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/cart_helper.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['count' => 0]);
    exit;
}

// Use SUM(quantity) to get total items
$stmt = $pdo->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$result = $stmt->fetch();
$count = (int)($result['total'] ?? 0);

echo json_encode(['count' => $count]);
?>