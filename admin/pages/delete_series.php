<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';

if(isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    // Cascading delete is set up in the database (ON DELETE CASCADE),
    // so deleting the series will automatically delete seasons and episodes.
    // However, we should try to delete the poster file if it exists.
    $query = mysqli_query($conn, "SELECT poster FROM series WHERE id = $id");
    if($query && mysqli_num_rows($query) > 0) {
        $row = mysqli_fetch_assoc($query);
        if(!empty($row['poster'])) {
            $poster_path = __DIR__ . "/../../uploads/" . $row['poster'];
            if(file_exists($poster_path)) {
                unlink($poster_path);
            }
        }
    }
    
    // Ideally we would also delete season posters and episode videos/thumbnails here,
    // but a full cleanup would require querying all child records before deleting.
    // For now, we rely on the DB CASCADE to remove the records.
    
    mysqli_query($conn, "DELETE FROM series WHERE id = $id");
}

header("Location: manage_series.php");
exit();
?>
