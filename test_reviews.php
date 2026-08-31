<?php
include "config/database.php";

$res = mysqli_query($conn, "SELECT * FROM reviews");
if(!$res) echo "Error: " . mysqli_error($conn);
else {
    echo "Found " . mysqli_num_rows($res) . " reviews.\n";
    while($row=mysqli_fetch_assoc($res)) {
        print_r($row);
    }
}
?>
