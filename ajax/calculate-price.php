<?php
require_once '../config/db.php';
header('Content-Type: application/json');

if(!isset($_POST['product_id']) || !isset($_POST['days'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

$product_id = $_POST['product_id'];
$days = (int)$_POST['days'];

if($days < 1) $days = 1;

$stmt = $pdo->prepare("SELECT price_per_day, deposit_amount FROM sarees WHERE id = ?");
$stmt->execute([$product_id]);
$saree = $stmt->fetch();

if($saree) {
    $rental_total = $saree['price_per_day'] * $days;
    $grand_total = $rental_total + $saree['deposit_amount'];
    
    echo json_encode([
        'success' => true,
        'days' => $days,
        'price_per_day' => $saree['price_per_day'],
        'rental_total' => $rental_total,
        'deposit' => $saree['deposit_amount'],
        'grand_total' => $grand_total,
        'formatted_rental' => '₹' . number_format($rental_total),
        'formatted_grand' => '₹' . number_format($grand_total)
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
}
?>