<?php
header('Content-Type: application/json');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include "../config/database.php";
require_once "subscription_helper.php";
require_once "payment_service.php";

function sendResponse($success, $data = [], $message = "") {
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message
    ]);
    exit();
}

if (!isset($_SESSION['user_id'])) {
    sendResponse(false, [], 'User not authenticated');
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(false, [], 'Invalid request method');
}

$inputJSON = file_get_contents('php://input');
$input = json_decode($inputJSON, true);

if ($action === 'create_order') {
    $plan_id = (int)($input['plan_id'] ?? 0);
    $payment_method = $input['payment_method'] ?? '';
    
    $valid_methods = ['gpay', 'phonepe'];
    if (!in_array($payment_method, $valid_methods)) {
        sendResponse(false, [], 'Invalid payment method');
    }
    
    // Validate Plan and fetch actual price
    $stmt = $conn->prepare("SELECT price, discount_price FROM subscription_plans WHERE id = ? AND is_active = 1");
    $stmt->bind_param("i", $plan_id);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res->num_rows === 0) {
        sendResponse(false, [], 'Invalid or inactive plan');
    }
    
    $plan = $res->fetch_assoc();
    $amount = $plan['price'];
    if (isset($plan['discount_price']) && $plan['discount_price'] > 0) {
        $amount = $plan['discount_price'];
    }
    
    // Create payment order
    $paymentService = new PaymentService($conn);
    $result = $paymentService->createPayment($user_id, $plan_id, $amount, $payment_method);
    
    if ($result['success']) {
        sendResponse(true, [
            'payment_id' => $result['payment_id'],
            'amount' => $amount
        ], 'Order created successfully');
    } else {
        sendResponse(false, [], 'Failed to initialize payment');
    }
}
elseif ($action === 'verify_payment') {
    $payment_id = $input['payment_id'] ?? '';
    
    if (empty($payment_id)) {
        sendResponse(false, [], 'Payment ID is required');
    }
    
    $paymentService = new PaymentService($conn);
    
    // Start transaction for safe activation
    mysqli_begin_transaction($conn);
    
    try {
        $result = $paymentService->verifyPayment($payment_id);
        
        if (!$result['success']) {
            throw new Exception($result['message']);
        }
        
        $transaction = $result['transaction'];
        
        // Ensure this transaction belongs to the current user
        if ($transaction['user_id'] != $user_id) {
            throw new Exception('Unauthorized payment verification');
        }
        
        // Activate subscription
        $assign_res = assignOrReplaceSubscription($conn, $user_id, $transaction['plan_id']);
        
        if ($assign_res !== true) {
            throw new Exception("Subscription activation failed: " . $assign_res);
        }
        
        // Fetch new subscription details
        $new_sub = getUserActiveSubscription($conn, $user_id);
        
        $_SESSION['is_subscribed'] = 1;
        $_SESSION['subscription_expires_at'] = $new_sub['end_date'];
        
        mysqli_commit($conn);
        
        sendResponse(true, [
            'new_subscription' => $new_sub
        ], 'Payment successful and subscription activated');
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        
        // Mark payment as failed locally if needed, though verification failed
        sendResponse(false, [], 'Payment processing error: ' . $e->getMessage());
    }
}
else {
    sendResponse(false, [], 'Unknown action');
}
?>
