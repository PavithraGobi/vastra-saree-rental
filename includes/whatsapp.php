<?php
// /vastra/includes/whatsapp.php

require_once __DIR__ . '/../config/app.php';

/**
 * Send booking receipt to customer
 */
function sendWhatsAppReceipt($orderData) {
    $message = "🪔 *" . SITE_NAME . " - Booking Confirmation* 🪔\n\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "*Order ID:* " . $orderData['order_id'] . "\n";
    $message .= "*Date:* " . date('d M Y, h:i A') . "\n";
    $message .= "*Customer:* " . $orderData['customer_name'] . "\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━\n\n";
    
    $message .= "*📦 Saree Details*\n";
    $message .= "─────────────────\n";
    $message .= "Name: " . $orderData['saree_name'] . "\n";
    $message .= "Occasion: " . ($orderData['occasion'] ?? 'Wedding') . "\n\n";
    
    $message .= "*📅 Rental Period*\n";
    $message .= "─────────────────\n";
    $message .= "From: " . date('d M Y', strtotime($orderData['rental_from'])) . "\n";
    $message .= "To: " . date('d M Y', strtotime($orderData['rental_to'])) . "\n";
    $message .= "Duration: " . $orderData['total_days'] . " day(s)\n\n";
    
    $message .= "*💰 Payment Summary*\n";
    $message .= "─────────────────\n";
    $message .= "Rental Amount: ₹" . number_format($orderData['rental_amount']) . "\n";
    $message .= "Refundable Deposit: ₹" . number_format($orderData['deposit_amount']) . "\n";
    if ($orderData['discount'] > 0) {
        $message .= "Coupon Discount: -₹" . number_format($orderData['discount']) . "\n";
    }
    $message .= "─────────────────\n";
    $message .= "*Total Paid:* ₹" . number_format($orderData['total_amount']) . "\n";
    $message .= "*Payment Method:* " . ucfirst($orderData['payment_method']) . "\n\n";
    
    $message .= "*🚚 Delivery Address*\n";
    $message .= "─────────────────\n";
    $message .= $orderData['address'] . "\n";
    $message .= $orderData['city'] . " - " . $orderData['pincode'] . "\n\n";
    
    $message .= "*📞 Need Help?*\n";
    $message .= "─────────────────\n";
    $message .= "Call/WhatsApp: " . SUPPORT_PHONE_DISPLAY . "\n";
    $message .= "Email: " . SUPPORT_EMAIL . "\n";
    $message .= "Website: " . SITE_URL . "\n\n";
    
    $message .= "━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "✨ *Thank you for choosing " . SITE_NAME . "!* ✨\n";
    $message .= "🪔 Rent the Tradition 🪔\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━";
    
    $encodedMessage = urlencode($message);
    $phone = preg_replace('/[^0-9]/', '', $orderData['phone']);
    if (substr($phone, 0, 2) != '91' && strlen($phone) == 10) {
        $phone = '91' . $phone;
    }
    
    return "https://wa.me/" . $phone . "?text=" . $encodedMessage;
}

/**
 * Send admin alert for new booking
 */
function sendWhatsAppAdminAlert($orderData) {
    $message = "🆕 *NEW RENTAL BOOKING* 🆕\n\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "*Order ID:* " . $orderData['order_id'] . "\n";
    $message .= "*Customer:* " . $orderData['customer_name'] . "\n";
    $message .= "*Phone:* " . $orderData['phone'] . "\n";
    $message .= "*Saree:* " . $orderData['saree_name'] . "\n";
    $message .= "*Period:* " . date('d M', strtotime($orderData['rental_from'])) . " - " . date('d M Y', strtotime($orderData['rental_to'])) . "\n";
    $message .= "*Amount:* ₹" . number_format($orderData['total_amount']) . "\n";
    $message .= "*Payment:* " . ucfirst($orderData['payment_method']) . "\n";
    $message .= "━━━━━━━━━━━━━━━━━━━━\n";
    $message .= "📍 *Address:*\n" . $orderData['address'] . ", " . $orderData['city'] . " - " . $orderData['pincode'] . "\n\n";
    $message .= "🔔 Check admin panel for details.";
    
    $encodedMessage = urlencode($message);
    $adminPhone = ADMIN_WHATSAPP_NUMBER;
    
    return "https://wa.me/" . $adminPhone . "?text=" . $encodedMessage;
}

/**
 * Main WhatsApp function for checkout (called by checkout.php)
 * This function maps checkout data to the receipt function
 */
function sendWhatsApp($data) {
    // Map the checkout data to the format expected by sendWhatsAppReceipt
    $orderData = [
        'order_id' => $data['order_id'] ?? 'ORD' . time(),
        'customer_name' => $data['name'] ?? 'Customer',
        'saree_name' => $data['saree'] ?? 'N/A',
        'occasion' => $data['occasion'] ?? 'Wedding',
        'rental_from' => $data['start'] ?? date('Y-m-d'),
        'rental_to' => $data['end'] ?? date('Y-m-d', strtotime('+3 days')),
        'total_days' => $data['total_days'] ?? 3,
        'rental_amount' => $data['amount'] ?? 0,
        'deposit_amount' => $data['deposit'] ?? 0,
        'discount' => $data['discount'] ?? 0,
        'total_amount' => ($data['amount'] ?? 0) + ($data['deposit'] ?? 0) - ($data['discount'] ?? 0),
        'payment_method' => $data['payment_method'] ?? 'COD',
        'address' => $data['address'] ?? 'Not provided',
        'city' => $data['city'] ?? 'Not provided',
        'pincode' => $data['pincode'] ?? '000000',
        'phone' => $data['phone'] ?? ''
    ];
    
    return sendWhatsAppReceipt($orderData);
}