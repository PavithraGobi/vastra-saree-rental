<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first!']);
    exit;
}

csrfVerifyAjax();

$data    = json_decode(file_get_contents('php://input'), true) ?: [];
$sareeId = (int)($data['saree_id'] ?? 0);

if (!$sareeId) {
    echo json_encode(['success' => false, 'message' => 'Invalid saree!']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND saree_id = ?");
$stmt->execute([$_SESSION['user_id'], $sareeId]);
$exists = $stmt->fetch();

if ($exists) {
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND saree_id = ?");
    $stmt->execute([$_SESSION['user_id'], $sareeId]);
    echo json_encode(['success' => true, 'wishlisted' => false, 'message' => 'Removed from wishlist']);
} else {
    $check = $pdo->prepare("SELECT id FROM sarees WHERE id = ? AND available = 1");
    $check->execute([$sareeId]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Saree not found.']);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, saree_id) VALUES (?, ?)");
    $stmt->execute([$_SESSION['user_id'], $sareeId]);
    echo json_encode(['success' => true, 'wishlisted' => true, 'message' => 'Added to wishlist!']);
}
