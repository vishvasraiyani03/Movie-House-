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
