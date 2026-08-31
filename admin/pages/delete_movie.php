<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';

if(isset($_GET['id']))
{
    $id = $_GET['id'];

    $result = mysqli_query($conn, "SELECT poster FROM movies WHERE id='$id'");
    if(mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);

        if(!empty($row['poster']) && file_exists(__DIR__ . "/../../uploads/".$row['poster']))
        {
            unlink(__DIR__ . "/../../uploads/".$row['poster']);
        }

        mysqli_query($conn, "DELETE FROM movies WHERE id='$id'");
    }
}

header("Location: index.php");
exit();
?>
