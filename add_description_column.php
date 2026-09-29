<?php
require_once __DIR__ . '/config/database.php';

$sql = "ALTER TABLE subscription_plans ADD COLUMN description TEXT NULL AFTER name";
if (mysqli_query($conn, $sql)) {
    echo "Column 'description' added successfully.\n";
} else {
    echo "Error adding column: " . mysqli_error($conn) . "\n";
}
?>
