<?php
include "config/database.php";

// Insert a test plan with discount
$sql = "INSERT INTO subscription_plans (name, description, price, discount_price, duration_days, is_active) VALUES ('Discount Plan', 'Test Plan', 100.00, 80.00, 30, 1)";
if (mysqli_query($conn, $sql)) {
    $plan_id = mysqli_insert_id($conn);
    echo "Inserted plan ID: $plan_id\n";
    
    // Test API fetching
    $ch = curl_init("http://localhost/movie_house/services/api_subscriptions.php?action=get_plans");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    $data = json_decode($response, true);
    
    $found = false;
    if (isset($data['success']) && $data['success']) {
        foreach ($data['data']['plans'] as $plan) {
            if ($plan['id'] == $plan_id) {
                echo "API returned plan. Discount Price: " . $plan['discount_price'] . "\n";
                if ($plan['discount_price'] == "80.00") {
                    $found = true;
                }
            }
        }
    }
    if ($found) {
        echo "TEST PASSED: get_plans returns discount_price.\n";
    } else {
        echo "TEST FAILED: get_plans did not return correct discount_price.\n";
    }
    
    // Clean up
    mysqli_query($conn, "DELETE FROM subscription_plans WHERE id = $plan_id");
} else {
    echo "Error: " . mysqli_error($conn);
}
?>
