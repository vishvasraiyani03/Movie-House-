<?php
include "config/database.php";
$res = mysqli_query($conn, "SELECT id, title, video_file FROM movies");
while($row = mysqli_fetch_assoc($res)){
    print_r($row);
}
?>
