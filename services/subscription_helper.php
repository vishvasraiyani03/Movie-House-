<?php
// subscription_helper.php
// Helps manage dynamic subscriptions for Movie House

function getUserActiveSubscription($conn, $user_id) {
    // Look for an active subscription that has not expired
    $sql = "SELECT us.*, sp.name as plan_name, sp.price, sp.duration_days, 
                   sp.features as plan_features, sp.usage_limits as plan_limits 
            FROM user_subscriptions us
            LEFT JOIN subscription_plans sp ON us.plan_id = sp.id
            WHERE us.user_id = $user_id 
              AND us.status = 'active' 
              AND us.end_date > NOW() 
            ORDER BY us.end_date DESC LIMIT 1";
    
    $result = mysqli_query($conn, $sql);
    if ($result && mysqli_num_rows($result) > 0) {
        $sub = mysqli_fetch_assoc($result);
        
        // Merge overridden features/limits if any
        $features = !empty($sub['overridden_features']) ? json_decode($sub['overridden_features'], true) : json_decode($sub['plan_features'], true);
        $limits = !empty($sub['overridden_limits']) ? json_decode($sub['overridden_limits'], true) : json_decode($sub['plan_limits'], true);
        
        $sub['effective_features'] = $features;
        $sub['effective_limits'] = $limits;
        
        return $sub;
    }
    
    return null;
}

function assignOrReplaceSubscription($conn, $user_id, $plan_id, $admin_id = null, $custom_end_date = null, $overridden_features = null) {
    // Ensure atomicity using transaction
    mysqli_begin_transaction($conn);
    
    try {
        // 1. Find existing active subscription
        $active_sub = getUserActiveSubscription($conn, $user_id);
        
        // 2. Get new plan details
        $plan_query = mysqli_query($conn, "SELECT duration_days FROM subscription_plans WHERE id = $plan_id");
        if (!$plan_query || mysqli_num_rows($plan_query) == 0) {
            throw new Exception("Invalid plan ID.");
        }
        $plan = mysqli_fetch_assoc($plan_query);
        
        // Calculate dates
        $start_date = date('Y-m-d H:i:s');
        $end_date = $custom_end_date ? $custom_end_date : date('Y-m-d H:i:s', strtotime("+" . $plan['duration_days'] . " days"));
        
        $created_by_val = $admin_id ? $admin_id : 'NULL';
        $overridden_features_val = $overridden_features ? "'" . mysqli_real_escape_string($conn, $overridden_features) . "'" : "NULL";

        // 3. Insert new subscription
        $insert_sub = "INSERT INTO user_subscriptions (user_id, plan_id, start_date, end_date, status, overridden_features, created_by, created_at) 
                       VALUES ($user_id, $plan_id, '$start_date', '$end_date', 'active', $overridden_features_val, $created_by_val, '$start_date')";
        
        if (!mysqli_query($conn, $insert_sub)) {
            throw new Exception("Error creating new subscription.");
        }
        
        $new_sub_id = mysqli_insert_id($conn);
        $prev_sub_id = 'NULL';
        $action = 'assigned';
        
        // 4. Mark old subscription as replaced if exists
        if ($active_sub) {
            $prev_sub_id = $active_sub['id'];
            $action = 'replaced';
            $update_old = "UPDATE user_subscriptions SET status = 'replaced', updated_at = NOW() WHERE id = $prev_sub_id";
            if (!mysqli_query($conn, $update_old)) {
                throw new Exception("Error marking old subscription as replaced.");
            }
        }
        
        // 5. Add to history
        $reason = $active_sub ? "Replaced active plan" : "New plan assigned";
        $insert_hist = "INSERT INTO subscription_history (user_id, previous_sub_id, new_sub_id, action, changed_by, reason) 
                        VALUES ($user_id, $prev_sub_id, $new_sub_id, '$action', $created_by_val, '$reason')";
        
        if (!mysqli_query($conn, $insert_hist)) {
            throw new Exception("Error logging subscription history.");
        }
        
        // Commit transaction
        mysqli_commit($conn);
        return true;
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return $e->getMessage();
    }
}
?>
