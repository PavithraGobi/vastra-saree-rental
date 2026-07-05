<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
require_once '../includes/validation.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first!']);
    exit;
}

csrfVerifyAjax();

$data       = json_decode(file_get_contents('php://input'), true) ?: [];
$sareeId    = (int)($data['saree_id'] ?? 0);
$rentalId   = (int)($data['rental_id'] ?? 0);
$rating     = (int)($data['rating'] ?? 0);
$reviewText = trim($data['review_text'] ?? '');

if (!$sareeId || !$rentalId || $rating < 1 || $rating > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid data!']);
    exit;
}

if (strlen($reviewText) > 2000) {
    echo json_encode(['success' => false, 'message' => 'Review is too long.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM rentals WHERE id = ? AND user_id = ? AND saree_id = ? AND status = 'completed'");
$stmt->execute([$rentalId, $_SESSION['user_id'], $sareeId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized!']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM reviews WHERE user_id = ? AND rental_id = ?");
$stmt->execute([$_SESSION['user_id'], $rentalId]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Already reviewed!']);
    exit;
}

$stmt = $pdo->prepare("
    INSERT INTO reviews (user_id, saree_id, rental_id, rating, review_text)
    VALUES (?, ?, ?, ?, ?)
");
$stmt->execute([$_SESSION['user_id'], $sareeId, $rentalId, $rating, $reviewText]);

echo json_encode(['success' => true, 'message' => 'Review submitted! ⭐']);
