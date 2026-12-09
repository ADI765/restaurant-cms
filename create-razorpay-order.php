<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/razorpay.php';

header('Content-Type: application/json');

if (empty($_SESSION['customer_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please sign in before placing an order.']);
    exit;
}

$amountInRupees = (float) ($_POST['total_amount'] ?? 0);
$amountInPaise  = (int) round($amountInRupees * 100);

if ($amountInPaise < 100) {
    http_response_code(400);
    echo json_encode(['error' => 'Order total must be at least ₹1.00.']);
    exit;
}

$receipt = 'pfc_' . (int) $_SESSION['customer_id'] . '_' . time();

if (RAZORPAY_SIMULATE_MODE) {
    echo json_encode([
        'simulated' => true,
        'order_id'  => 'order_sim_' . bin2hex(random_bytes(6)),
        'amount'    => $amountInPaise,
        'currency'  => RAZORPAY_CURRENCY,
        'key'       => RAZORPAY_KEY_ID,
        'receipt'   => $receipt,
    ]);
    exit;
}

$ch = curl_init('https://api.razorpay.com/v1/orders');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_USERPWD        => RAZORPAY_KEY_ID . ':' . RAZORPAY_KEY_SECRET,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode([
        'amount'   => $amountInPaise,
        'currency' => RAZORPAY_CURRENCY,
        'receipt'  => $receipt,
    ]),
]);

$rawResponse = curl_exec($ch);
$httpCode    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$response = json_decode($rawResponse ?: '', true);

if ($httpCode < 200 || $httpCode >= 300 || empty($response['id'])) {
    http_response_code(502);
    echo json_encode(['error' => 'Unable to initialize payment gateway order.']);
    exit;
}

echo json_encode([
    'simulated' => false,
    'order_id'  => $response['id'],
    'amount'    => $amountInPaise,
    'currency'  => RAZORPAY_CURRENCY,
    'key'       => RAZORPAY_KEY_ID,
    'receipt'   => $receipt,
]);