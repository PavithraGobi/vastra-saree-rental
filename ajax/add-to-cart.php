<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first!']);
    exit;
}

$data     = json_decode(file_get_contents('php://input'), true);
$sareeId  = (int)($data['saree_id'] ?? 0);
$from     = $data['from'] ?? '';
$to       = $data['to'] ?? '';

if (!$sareeId || !$from || !$to) {
    echo json_encode(['success' => false, 'message' => 'Invalid data!']);
    exit;
}

// Calculate days
$fromDate  = new DateTime($from);
$toDate    = new DateTime($to);
$days      = $toDate->diff($fromDate)->days;

if ($days <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid dates!']);
    exit;
}

// Check if already in cart
$stmt = $pdo->prepare("SELECT id FROM cart WHERE user_id = ? AND saree_id = ?");
$stmt->execute([$_SESSION['user_id'], $sareeId]);

if ($stmt->fetch()) {
    // Update existing
    $stmt = $pdo->prepare(
        "UPDATE cart SET rental_from = ?, rental_to = ?, total_days = ? 
         WHERE user_id = ? AND saree_id = ?"
    );
    $stmt->execute([$from, $to, $days, $_SESSION['user_id'], $sareeId]);
} else {
    // Insert new
    $stmt = $pdo->prepare(
        "INSERT INTO cart (user_id, saree_id, rental_from, rental_to, total_days) 
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$_SESSION['user_id'], $sareeId, $from, $to, $days]);
}

echo json_encode(['success' => true]);
?>