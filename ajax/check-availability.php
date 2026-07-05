<?php
require_once '../config/db.php';
require_once '../includes/csrf.php';
require_once '../includes/validation.php';

header('Content-Type: application/json');

csrfVerifyAjax();

if (!isset($_POST['product_id'], $_POST['start_date'], $_POST['end_date'])) {
    echo json_encode(['success' => false, 'message' => 'Missing parameters']);
    exit;
}

$product_id = (int)$_POST['product_id'];
$start_date = trim($_POST['start_date']);
$end_date   = trim($_POST['end_date']);

$dateCheck = validateRentalDates($start_date, $end_date);
if (!$dateCheck['valid']) {
    echo json_encode(['success' => false, 'message' => $dateCheck['message']]);
    exit;
}

if (isSareeBookedForDates($pdo, $product_id, $start_date, $end_date)) {
    echo json_encode(['success' => true, 'available' => false, 'message' => 'Not available for selected dates']);
    exit;
}

$stmt2 = $pdo->prepare("SELECT price_per_day, deposit_amount FROM sarees WHERE id = ? AND available = 1");
$stmt2->execute([$product_id]);
$saree = $stmt2->fetch();

if (!$saree) {
    echo json_encode(['success' => false, 'message' => 'Product not found']);
    exit;
}

$days         = $dateCheck['days'];
$rental_total = $saree['price_per_day'] * $days;
$grand_total  = $rental_total + $saree['deposit_amount'];

echo json_encode([
    'success'      => true,
    'available'    => true,
    'days'         => $days,
    'rental_total' => $rental_total,
    'deposit'      => $saree['deposit_amount'],
    'grand_total'  => $grand_total,
]);
