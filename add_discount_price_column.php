<?php
include "config/database.php";

echo "Starting database update for discount_price column...\n";

// Add discount_price column to subscription_plans
$sql = "ALTER TABLE `subscription_plans` ADD `discount_price` decimal(10,2) DEFAULT NULL AFTER `price`";

if (mysqli_query($conn, $sql)) {
    echo "Successfully added 'discount_price' column to 'subscription_plans' table.\n";
} else {
    // Check if error is because column already exists
    if (strpos(mysqli_error($conn), 'Duplicate column name') !== false) {
        echo "Column 'discount_price' already exists in 'subscription_plans' table.\n";
    } else {
        echo "Error adding 'discount_price' column: " . mysqli_error($conn) . "\n";
    }
}
?>
