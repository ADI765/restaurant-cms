<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/razorpay.php';

header('Content-Type: application/json');

if (empty($_SESSION['customer_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$localOrderId = (int) ($_POST['local_order_id'] ?? 0);
$rpOrderId    = trim($_POST['razorpay_order_id'] ?? '');
$rpPaymentId  = trim($_POST['razorpay_payment_id'] ?? '');
$rpSignature  = trim($_POST['razorpay_signature'] ?? '');

if ($rpOrderId === '' || $rpPaymentId === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing payment reference IDs']);
    exit;
}

if (!RAZORPAY_SIMULATE_MODE) {
    $expected = hash_hmac('sha256', $rpOrderId . '|' . $rpPaymentId, RAZORPAY_KEY_SECRET);
    if ($rpSignature === '' || !hash_equals($expected, $rpSignature)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Payment signature verification failed']);
        exit;
    }
}

$status = RAZORPAY_SIMULATE_MODE ? 'simulated_paid' : 'paid';

if ($localOrderId > 0) {
    $stmt = $conn->prepare(
        'UPDATE orders SET payment_status = ?, razorpay_order_id = ?, razorpay_payment_id = ? WHERE id = ? AND customer_id = ?'
    );
    if ($stmt) {
        $customerId = (int) $_SESSION['customer_id'];
        $stmt->bind_param('sssii', $status, $rpOrderId, $rpPaymentId, $localOrderId, $customerId);
        $stmt->execute();
        $stmt->close();
    }
}

echo json_encode([
    'success'        => true,
    'payment_status' => $status,
    'order_id'       => $rpOrderId,
    'payment_id'     => $rpPaymentId,
]);