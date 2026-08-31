<?php
header('Content-Type: application/json');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include "../config/database.php";
require_once "subscription_helper.php";

// Standard JSON response function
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

if ($action === 'get_plans') {
    // Fetch all active plans
    $plans_query = mysqli_query($conn, "SELECT * FROM subscription_plans WHERE is_active = 1 ORDER BY price ASC");
    $active_plans = [];
    if ($plans_query) {
        while($p = mysqli_fetch_assoc($plans_query)) {
            $p['features'] = json_decode($p['features'], true) ?? [];
            $active_plans[] = $p;
        }
    }

    // Fetch user's current active subscription
    $active_sub = getUserActiveSubscription($conn, $user_id);
    
    sendResponse(true, [
        'plans' => $active_plans,
        'current_subscription' => $active_sub
    ], 'Plans fetched successfully');
}
elseif ($action === 'subscribe') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse(false, [], 'Invalid request method');
    }
    
    // Read JSON payload if content type is json, otherwise $_POST
    $inputJSON = file_get_contents('php://input');
    $input = json_decode($inputJSON, true);
    
    $plan_id = null;
    if (isset($input['plan_id'])) {
        $plan_id = (int)$input['plan_id'];
    } elseif (isset($_POST['plan_id'])) {
        $plan_id = (int)$_POST['plan_id'];
    }
    
    if (!$plan_id) {
        sendResponse(false, [], 'Plan ID is required');
    }
    
    // Verify plan exists and is active
    $check_plan = mysqli_query($conn, "SELECT * FROM subscription_plans WHERE id = $plan_id AND is_active = 1");
    if (!$check_plan || mysqli_num_rows($check_plan) === 0) {
        sendResponse(false, [], 'Invalid or inactive subscription plan selected.');
    }
    $plan_details = mysqli_fetch_assoc($check_plan);
    
    // Process subscription
    $res = assignOrReplaceSubscription($conn, $user_id, $plan_id);
    
    if ($res === true) {
        // Fetch newly created subscription to send back
        $new_sub = getUserActiveSubscription($conn, $user_id);
        
        // Update session
        $_SESSION['is_subscribed'] = 1;
        $_SESSION['subscription_expires_at'] = $new_sub['end_date'];
        
        sendResponse(true, [
            'new_subscription' => $new_sub
        ], 'Payment successful. Subscription activated/upgraded!');
    } else {
        sendResponse(false, [], 'Failed to activate subscription: ' . $res);
    }
}
else {
    sendResponse(false, [], 'Unknown action');
}
