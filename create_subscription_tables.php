<?php
include "config/database.php";

echo "Starting database migration for dynamic subscriptions...\n";

// 1. Create subscription_plans table
$sql1 = "CREATE TABLE IF NOT EXISTS `subscription_plans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `discount_price` decimal(10,2) DEFAULT NULL,
  `duration_days` int(11) NOT NULL,
  `features` text DEFAULT NULL,
  `usage_limits` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql1)) {
    echo "Table 'subscription_plans' checked/created successfully.\n";
} else {
    echo "Error creating 'subscription_plans': " . mysqli_error($conn) . "\n";
}

// Insert default plans if the table is empty
$check_plans = mysqli_query($conn, "SELECT COUNT(*) as count FROM subscription_plans");
$row = mysqli_fetch_assoc($check_plans);
if ($row['count'] == 0) {
    $features_basic = json_encode(["Full HD Streaming", "Watch on 1 Device", "Cancel Anytime"]);
    $features_standard = json_encode(["Full HD Streaming", "Watch on 2 Devices", "Save 15%"]);
    $features_pro = json_encode(["4K Ultra HD", "Watch on 3 Devices", "Save 25%"]);
    
    $insert_plans = "INSERT INTO `subscription_plans` (`name`, `price`, `duration_days`, `features`, `is_active`) VALUES
    ('Trial (Legacy)', 9.00, 1, '$features_basic', 0),
    ('Short (Legacy)', 29.00, 7, '$features_basic', 0),
    ('Basic', 99.00, 30, '$features_basic', 1),
    ('Standard', 249.00, 90, '$features_standard', 1),
    ('Pro', 499.00, 180, '$features_pro', 1),
    ('Premium', 799.00, 365, '$features_pro', 1)";
    
    if (mysqli_query($conn, $insert_plans)) {
        echo "Default subscription plans inserted.\n";
    } else {
        echo "Error inserting default plans: " . mysqli_error($conn) . "\n";
    }
}

// 2. Create user_subscriptions table
$sql2 = "CREATE TABLE IF NOT EXISTS `user_subscriptions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `status` enum('active', 'pending', 'expired', 'cancelled', 'replaced', 'suspended') DEFAULT 'active',
  `overridden_features` text DEFAULT NULL,
  `overridden_limits` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql2)) {
    echo "Table 'user_subscriptions' checked/created successfully.\n";
} else {
    echo "Error creating 'user_subscriptions': " . mysqli_error($conn) . "\n";
}

// 3. Create subscription_history table
$sql3 = "CREATE TABLE IF NOT EXISTS `subscription_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `previous_sub_id` int(11) DEFAULT NULL,
  `new_sub_id` int(11) DEFAULT NULL,
  `action` enum('assigned', 'replaced', 'extended', 'cancelled') NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql3)) {
    echo "Table 'subscription_history' checked/created successfully.\n";
} else {
    echo "Error creating 'subscription_history': " . mysqli_error($conn) . "\n";
}

// 4. Migrate existing users with active subscriptions
echo "Migrating existing active subscriptions...\n";
$legacy_users = mysqli_query($conn, "SELECT id, subscription_expires_at FROM users WHERE is_subscribed = 1 AND subscription_expires_at > NOW()");

if ($legacy_users && mysqli_num_rows($legacy_users) > 0) {
    $migrated = 0;
    while ($user = mysqli_fetch_assoc($legacy_users)) {
        $u_id = $user['id'];
        $expires = $user['subscription_expires_at'];
        
        // Check if user already migrated
        $check_migrated = mysqli_query($conn, "SELECT id FROM user_subscriptions WHERE user_id = $u_id AND status = 'active' AND end_date = '$expires'");
        if (mysqli_num_rows($check_migrated) == 0) {
            // Assign a legacy plan (assume plan 3 - Basic as a fallback if plan doesn't exactly match)
            $start_date = date('Y-m-d H:i:s'); // Just use now as start date since we don't have historical start
            $insert_sub = "INSERT INTO user_subscriptions (user_id, plan_id, start_date, end_date, status, created_at) 
                           VALUES ($u_id, 3, '$start_date', '$expires', 'active', '$start_date')";
            if (mysqli_query($conn, $insert_sub)) {
                $new_sub_id = mysqli_insert_id($conn);
                $hist_query = "INSERT INTO subscription_history (user_id, new_sub_id, action, reason) 
                               VALUES ($u_id, $new_sub_id, 'assigned', 'Migrated from legacy system')";
                mysqli_query($conn, $hist_query);
                $migrated++;
            }
        }
    }
    echo "Successfully migrated $migrated users.\n";
} else {
    echo "No legacy users to migrate or already migrated.\n";
}

echo "Migration complete.\n";
?>
