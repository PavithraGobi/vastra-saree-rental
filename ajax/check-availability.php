<?php
require_once '../config/db.php';
session_start();

header('Content-Type: application/json');

if(!isset($_POST['product_id']) || !isset($_POST['start_date']) || !isset($_POST['end_date'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

$product_id = $_POST['product_id'];
$start_date = $_POST['start_date'];
$end_date = $_POST['end_date'];

// Check availability
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM rentals 
    WHERE saree_id = ? 
    AND status IN ('confirmed', 'active')
    AND (
        (rental_from BETWEEN ? AND ?) OR
        (rental_to BETWEEN ? AND ?) OR
        (rental_from <= ? AND rental_to >= ?)
    )
");
$stmt->execute([$product_id, $start_date, $end_date, $start_date, $end_date, $start_date, $end_date]);
$count = $stmt->fetchColumn();

if($count == 0) {
    // Calculate price
    $stmt2 = $pdo->prepare("SELECT price_per_day, deposit_amount FROM sarees WHERE id = ?");
    $stmt2->execute([$product_id]);
    $saree = $stmt2->fetch();
    
    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $days = $start->diff($end)->days;
    if($days <= 0) $days = 1;
    
    $rental_total = $saree['price_per_day'] * $days;
    $grand_total = $rental_total + $saree['deposit_amount'];
    
    echo json_encode([
        'success' => true,
        'available' => true,
        'days' => $days,
        'rental_total' => $rental_total,
        'deposit' => $saree['deposit_amount'],
        'grand_total' => $grand_total
    ]);
} else {
    echo json_encode(['success' => true, 'available' => false, 'message' => 'Not available for selected dates']);
}
?>