<?php
require_once '../config/db.php';
require_once '../config/app.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
require_once '../includes/cart_helper.php';

// ─── SET HEADERS ───
header('Content-Type: application/json');

// ─── REQUIRE LOGIN ───
// This will automatically handle AJAX responses with proper JSON
requireLogin();

// ─── VERIFY CSRF ───
csrfVerifyAjax();

// ─── GET INPUT ───
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request. Please try again.'
    ]);
    exit;
}

$saree_id = (int)($data['saree_id'] ?? 0);
$days = (int)($data['days'] ?? 3);
$quantity = (int)($data['quantity'] ?? 1);
$rental_from = $data['rental_from'] ?? date('Y-m-d');
$rental_to = $data['rental_to'] ?? date('Y-m-d', strtotime("+$days days"));

// ─── VALIDATE SAREED ID ───
if (!$saree_id) {
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid product selection. Please try again.'
    ]);
    exit;
}

// ─── GET SAREED DETAILS ───
$stmt = $pdo->prepare("SELECT * FROM sarees WHERE id = ? AND available = 1");
$stmt->execute([$saree_id]);
$saree = $stmt->fetch();

if (!$saree) {
    echo json_encode([
        'success' => false, 
        'message' => 'This saree is currently not available.'
    ]);
    exit;
}

// ─── VALIDATE DATES ───
if ($rental_from < date('Y-m-d')) {
    echo json_encode([
        'success' => false, 
        'message' => 'Please select a rental date starting from today or later.'
    ]);
    exit;
}

if ($rental_to < $rental_from) {
    echo json_encode([
        'success' => false, 
        'message' => 'End date must be after the start date.'
    ]);
    exit;
}

// Calculate actual days
$date1 = new DateTime($rental_from);
$date2 = new DateTime($rental_to);
$interval = $date1->diff($date2);
$actual_days = $interval->days;

if ($actual_days < 1) {
    echo json_encode([
        'success' => false, 
        'message' => 'Minimum rental period is 1 day.'
    ]);
    exit;
}

if ($quantity < 1) {
    echo json_encode([
        'success' => false, 
        'message' => 'Please select at least 1 item.'
    ]);
    exit;
}

// ─── CHECK IF USER ALREADY HAS THIS ITEM ───
$checkOwnCart = $pdo->prepare("
    SELECT id, rental_from, rental_to 
    FROM cart 
    WHERE user_id = ? AND saree_id = ?
");
$checkOwnCart->execute([$_SESSION['user_id'], $saree_id]);
$ownCartItem = $checkOwnCart->fetch();

// ─── CHECK AVAILABILITY ───
$available = checkAvailabilityExcludingOwn(
    $pdo, 
    $saree_id, 
    $rental_from, 
    $rental_to, 
    $_SESSION['user_id'], 
    $ownCartItem['id'] ?? null
);

if (!$available) {
    echo json_encode([
        'success' => false, 
        'message' => "'{$saree['name']}' is not available for these dates. Please try different dates or adjust your rental period."
    ]);
    exit;
}

// ─── ACQUIRE LOCK ───
$locked = acquireLock($pdo, $saree_id, $rental_from, $rental_to, $_SESSION['user_id']);

if (!$locked) {
    echo json_encode([
        'success' => false, 
        'message' => 'This saree is currently being booked by another customer. Please try again in a moment.'
    ]);
    exit;
}

// ─── CALCULATE PRICES ───
$price_per_day = (float)$saree['price_per_day'];
$deposit_per_item = (float)$saree['deposit_amount'];
$total_price = $price_per_day * $actual_days * $quantity;
$total_deposit = $deposit_per_item * $quantity;

try {
    // ─── CHECK IF ITEM ALREADY IN CART ───
    $stmt = $pdo->prepare("
        SELECT id, rental_from, rental_to, total_days, quantity, total_price, deposit
        FROM cart 
        WHERE user_id = ? AND saree_id = ?
    ");
    $stmt->execute([$_SESSION['user_id'], $saree_id]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Release old lock if dates changed
        if ($existing['rental_from'] != $rental_from || $existing['rental_to'] != $rental_to) {
            releaseLock($pdo, $saree_id, $existing['rental_from'], $existing['rental_to'], $_SESSION['user_id']);
        }
        
        // Update existing cart item
        $new_quantity = $existing['quantity'] + $quantity;
        $new_total = $price_per_day * $actual_days * $new_quantity;
        $new_deposit = $deposit_per_item * $new_quantity;
        
        $stmt = $pdo->prepare("
            UPDATE cart 
            SET quantity = ?, 
                total_days = ?,
                total_price = ?, 
                deposit = ?,
                rental_from = ?,
                rental_to = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $new_quantity,
            $actual_days,
            $new_total,
            $new_deposit,
            $rental_from,
            $rental_to,
            $existing['id']
        ]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Cart updated! ' . $new_quantity . ' item(s) in cart.'
        ]);
    } else {
        // Insert new cart item
        $stmt = $pdo->prepare("
            INSERT INTO cart (
                user_id, 
                saree_id,
                quantity,
                rental_from, 
                rental_to, 
                total_days, 
                total_price, 
                deposit
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $saree_id,
            $quantity,
            $rental_from,
            $rental_to,
            $actual_days,
            $total_price,
            $total_deposit
        ]);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Added to cart successfully!'
        ]);
    }
} catch (PDOException $e) {
    // Release lock on error
    releaseLock($pdo, $saree_id, $rental_from, $rental_to, $_SESSION['user_id']);
    error_log('add-to-cart.php DB error: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => APP_DEBUG ? ('Database error: ' . $e->getMessage()) : 'Unable to add to cart. Please try again.'
    ]);
}
?>