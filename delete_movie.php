<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'){
    header("Location: index.php");
    exit();
}
include "config/database.php";

if(isset($_GET['id']))
{
    $id = $_GET['id'];

    $result = mysqli_query($conn, "SELECT poster FROM movies WHERE id='$id'");
    $row = mysqli_fetch_assoc($result);

    if(file_exists("uploads/".$row['poster']))
    {
        unlink("uploads/".$row['poster']);
    }

    mysqli_query($conn, "DELETE FROM movies WHERE id='$id'");
}

header("Location: index.php");
exit();
?>