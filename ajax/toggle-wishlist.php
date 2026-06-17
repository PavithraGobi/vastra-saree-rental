<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first!']);
    exit;
}

$data    = json_decode(file_get_contents('php://input'), true);
$sareeId = (int)($data['saree_id'] ?? 0);

if (!$sareeId) {
    echo json_encode(['success' => false, 'message' => 'Invalid saree!']);
    exit;
}

// Check if already in wishlist
$stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND saree_id = ?");
$stmt->execute([$_SESSION['user_id'], $sareeId]);
$exists = $stmt->fetch();

if ($exists) {
    // Remove from wishlist
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND saree_id = ?");
    $stmt->execute([$_SESSION['user_id'], $sareeId]);
    echo json_encode(['success' => true, 'wishlisted' => false, 'message' => 'Removed from wishlist']);
} else {
    // Add to wishlist
    $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, saree_id) VALUES (?, ?)");
    $stmt->execute([$_SESSION['user_id'], $sareeId]);
    echo json_encode(['success' => true, 'wishlisted' => true, 'message' => 'Added to wishlist!']);
}
?>