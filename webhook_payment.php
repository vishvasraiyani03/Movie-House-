<?php
// Mock Webhook receiver for async payment updates
header('Content-Type: application/json');

include "config/database.php";
require_once "payment_service.php";
require_once "subscription_helper.php";

$inputJSON = file_get_contents('php://input');
$payload = json_decode($inputJSON, true);

if (!$payload) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit();
}

$paymentService = new PaymentService($conn);
$event = $payload['event'] ?? '';
$payment_id = $payload['payment_id'] ?? '';

if ($event === 'payment.success') {
    mysqli_begin_transaction($conn);
    try {
        $result = $paymentService->handleWebhook($payload);
        if ($result && isset($result['success']) && $result['success']) {
            $transaction = $result['transaction'];
            
            // Activate subscription securely in the background
            $assign_res = assignOrReplaceSubscription($conn, $transaction['user_id'], $transaction['plan_id']);
            if ($assign_res === true) {
                mysqli_commit($conn);
                http_response_code(200);
                echo json_encode(['success' => true]);
                exit();
            } else {
                throw new Exception("Failed to assign subscription: $assign_res");
            }
        } else {
            throw new Exception("Payment service verification failed or already processed");
        }
    } catch (Exception $e) {
        mysqli_rollback($conn);
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit();
    }
} elseif ($event === 'payment.failed') {
    $paymentService->handleWebhook($payload);
    http_response_code(200);
    echo json_encode(['success' => true]);
    exit();
}

http_response_code(200);
echo json_encode(['success' => true, 'message' => 'Event ignored']);
?>
