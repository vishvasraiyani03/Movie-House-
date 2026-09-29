<?php
include "config/database.php";

$message = "";

// Check if role column exists
$check_sql = "SHOW COLUMNS FROM `users` LIKE 'role'";
$check_result = mysqli_query($conn, $check_sql);

if(mysqli_num_rows($check_result) == 0) {
    // Column doesn't exist, so add it
    $sql = "ALTER TABLE `users` ADD COLUMN `role` ENUM('user', 'admin') DEFAULT 'user'";
    
    if(mysqli_query($conn, $sql)) {
        $message .= "<div class='alert alert-success'>'role' column added successfully.</div>";
        
        // Update admin user role
        $update_sql = "UPDATE `users` SET `role`='admin' WHERE `email`='admin@example.com'";
        if(mysqli_query($conn, $update_sql)) {
            $message .= "<div class='alert alert-success'>Admin user updated to 'admin' role.</div>";
        } else {
            $message .= "<div class='alert alert-danger'>Error updating admin user: " . mysqli_error($conn) . "</div>";
        }
    } else {
        $message .= "<div class='alert alert-danger'>Error adding 'role' column: " . mysqli_error($conn) . "</div>";
    }
} else {
    $message .= "<div class='alert alert-info'>'role' column already exists. No action taken.</div>";
}

// Check if is_subscribed column exists
$check_sub_sql = "SHOW COLUMNS FROM `users` LIKE 'is_subscribed'";
$check_sub_result = mysqli_query($conn, $check_sub_sql);

if(mysqli_num_rows($check_sub_result) == 0) {
    // Column doesn't exist, so add it
    $sql = "ALTER TABLE `users` ADD COLUMN `is_subscribed` TINYINT(1) DEFAULT 0";
    
    if(mysqli_query($conn, $sql)) {
        $message .= "<div class='alert alert-success'>'is_subscribed' column added successfully.</div>";
    } else {
        $message .= "<div class='alert alert-danger'>Error adding 'is_subscribed' column: " . mysqli_error($conn) . "</div>";
    }
} else {
    $message .= "<div class='alert alert-info'>'is_subscribed' column already exists. No action taken.</div>";
}

// Check if subscription_expires_at column exists
$check_exp_sql = "SHOW COLUMNS FROM `users` LIKE 'subscription_expires_at'";
$check_exp_result = mysqli_query($conn, $check_exp_sql);

if(mysqli_num_rows($check_exp_result) == 0) {
    // Column doesn't exist, so add it
    $sql = "ALTER TABLE `users` ADD COLUMN `subscription_expires_at` DATETIME DEFAULT NULL";
    
    if(mysqli_query($conn, $sql)) {
        $message .= "<div class='alert alert-success'>'subscription_expires_at' column added successfully.</div>";
    } else {
        $message .= "<div class='alert alert-danger'>Error adding 'subscription_expires_at' column: " . mysqli_error($conn) . "</div>";
    }
} else {
    $message .= "<div class='alert alert-info'>'subscription_expires_at' column already exists. No action taken.</div>";
}

// Check if reviews table exists
$check_reviews_sql = "SHOW TABLES LIKE 'reviews'";
$check_reviews_result = mysqli_query($conn, $check_reviews_sql);

if(mysqli_num_rows($check_reviews_result) == 0) {
    // Table doesn't exist, so create it
    $sql = "CREATE TABLE `reviews` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `movie_id` int(11) NOT NULL,
        `user_name` varchar(100) NOT NULL,
        `rating` int(11) NOT NULL,
        `review` text NOT NULL,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    
    if(mysqli_query($conn, $sql)) {
        $message .= "<div class='alert alert-success'>'reviews' table created successfully.</div>";
    } else {
        $message .= "<div class='alert alert-danger'>Error creating 'reviews' table: " . mysqli_error($conn) . "</div>";
    }
} else {
    $message .= "<div class='alert alert-info'>'reviews' table already exists. No action taken.</div>";
}
// Check if discount_price column exists in subscription_plans
$check_discount_sql = "SHOW COLUMNS FROM `subscription_plans` LIKE 'discount_price'";
$check_discount_result = mysqli_query($conn, $check_discount_sql);

if($check_discount_result && mysqli_num_rows($check_discount_result) == 0) {
    // Column doesn't exist, so add it
    $sql = "ALTER TABLE `subscription_plans` ADD COLUMN `discount_price` DECIMAL(10,2) DEFAULT NULL AFTER `price`";
    
    if(mysqli_query($conn, $sql)) {
        $message .= "<div class='alert alert-success'>'discount_price' column added successfully to subscription_plans.</div>";
    } else {
        $message .= "<div class='alert alert-danger'>Error adding 'discount_price' column: " . mysqli_error($conn) . "</div>";
    }
} else {
    $message .= "<div class='alert alert-info'>'discount_price' column already exists in subscription_plans (or table doesn't exist). No action taken.</div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Database Update | Movie House</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-dark text-light">
<div class="container mt-5">
    <h2>Database Update Tool</h2>
    <div class="mt-4">
        <?php echo $message; ?>
    </div>
    <a href="index.php" class="btn btn-primary mt-3">Go to Homepage</a>
</div>
</body>
</html>
