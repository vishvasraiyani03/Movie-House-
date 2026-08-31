<?php
include "config/database.php";
$res = mysqli_query($conn, "SHOW COLUMNS FROM movies");
while($row = mysqli_fetch_assoc($res)) {
    print_r($row);
}
?>
