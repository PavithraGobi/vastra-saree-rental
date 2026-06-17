<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first!']);
    exit;
}

$data      = json_decode(file_get_contents('php://input'), true);
$sareeId   = (int)($data['saree_id'] ?? 0);
$rentalId  = (int)($data['rental_id'] ?? 0);
$rating    = (int)($data['rating'] ?? 0);
$reviewText = trim($data['review_text'] ?? '');

if (!$sareeId || !$rentalId || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid data!']);
    exit;
}

// Verify rental belongs to this user
$stmt = $pdo->prepare("SELECT id FROM rentals WHERE id = ? AND user_id = ? AND saree_id = ?");
$stmt->execute([$rentalId, $_SESSION['user_id'], $sareeId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit;
}

// Check already reviewed
$stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND rental_id = ?");
$stmt->execute([$_SESSION['user_id'], $rentalId]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Already reviewed!']);
    exit;
}

// Insert review
$stmt = $pdo->prepare("
    INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$_SESSION['user_id'], $sareeId, $rentalId, $rating, $reviewText]);

echo json_encode(['success' => true, 'message' => 'Review submitted! ⭐']);
?>