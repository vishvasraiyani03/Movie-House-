<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_role'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header("Location: admin/pages/index.php");
    } else {
        header("Location: user/pages/index.php");
    }
} else {
    // If not logged in, they can go to login or user pages.
    header("Location: auth/login.php");
}
exit();
?>
