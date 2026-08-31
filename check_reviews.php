<?php
include "config/database.php";
$res = mysqli_query($conn, "SELECT * FROM reviews");
while($row = mysqli_fetch_assoc($res)) {
    print_r($row);
}
?>
