<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';

if(isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $query = mysqli_query($conn, "SELECT series_id, poster FROM seasons WHERE id = $id");
    if($query && mysqli_num_rows($query) > 0) {
        $row = mysqli_fetch_assoc($query);
        $series_id = $row['series_id'];
        
        if(!empty($row['poster'])) {
            $poster_path = __DIR__ . "/../../uploads/" . $row['poster'];
            if(file_exists($poster_path)) {
                unlink($poster_path);
            }
        }
        
        mysqli_query($conn, "DELETE FROM seasons WHERE id = $id");
        
        header("Location: series_details.php?id=$series_id");
        exit();
    }
}

header("Location: manage_series.php");
exit();
?>
