<?php
include "config/database.php";

echo "Starting database migration for payment_transactions...\n";

$sql = "CREATE TABLE IF NOT EXISTS `payment_transactions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `payment_id` varchar(100) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan_id` int(11) NOT NULL,
  `gateway` varchar(50) DEFAULT 'mock_gateway',
  `gateway_order_id` varchar(100) DEFAULT NULL,
  `gateway_payment_id` varchar(100) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'INR',
  `payment_method` enum('gpay', 'phonepe') DEFAULT NULL,
  `status` enum('idle', 'payment_initiated', 'payment_pending', 'payment_processing', 'payment_success', 'payment_failed', 'payment_cancelled', 'payment_refunded') DEFAULT 'payment_initiated',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_id_unique` (`payment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql)) {
    echo "Table 'payment_transactions' checked/created successfully.\n";
} else {
    echo "Error creating 'payment_transactions': " . mysqli_error($conn) . "\n";
}
?>
