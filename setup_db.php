<?php
include "config/database.php";
$sql = "ALTER TABLE movies ADD video_file VARCHAR(255) NULL AFTER poster";
if(mysqli_query($conn, $sql)){
    echo "Success: video_file added. <br>";
} else {
    echo "Error: " . mysqli_error($conn) . "<br>";
}
?>
