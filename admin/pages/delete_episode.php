<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';

if(isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    $query = mysqli_query($conn, "SELECT e.video_file, e.thumbnail, s.series_id FROM episodes e JOIN seasons s ON e.season_id = s.id WHERE e.id = $id");
    if($query && mysqli_num_rows($query) > 0) {
        $row = mysqli_fetch_assoc($query);
        $series_id = $row['series_id'];
        
        if(!empty($row['video_file'])) {
            $video_path = __DIR__ . "/../../uploads/videos/" . $row['video_file'];
            if(file_exists($video_path)) {
                unlink($video_path);
            }
        }
        
        if(!empty($row['thumbnail'])) {
            $thumbnail_path = __DIR__ . "/../../uploads/" . $row['thumbnail'];
            if(file_exists($thumbnail_path)) {
                unlink($thumbnail_path);
            }
        }
        
        mysqli_query($conn, "DELETE FROM episodes WHERE id = $id");
        
        header("Location: series_details.php?id=$series_id");
        exit();
    }
}

header("Location: manage_series.php");
exit();
?>
