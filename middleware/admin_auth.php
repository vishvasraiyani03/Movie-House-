<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/constants.php';

if(!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'){
    // Not an admin, redirect to login or user dashboard
    header("Location: " . BASE_URL . "/auth/login.php");
    exit();
}
