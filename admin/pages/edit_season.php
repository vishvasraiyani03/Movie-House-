<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

if(!isset($_GET['id'])) {
    header("Location: manage_series.php");
    exit();
}

$id = intval($_GET['id']);
$season_query = mysqli_query($conn, "SELECT * FROM seasons WHERE id = $id");
if(mysqli_num_rows($season_query) == 0) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Season not found.</div></div>";
    include __DIR__ . '/../layouts/footer.php';
    exit();
}
$season = mysqli_fetch_assoc($season_query);
$series_id = $season['series_id'];

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($_POST) && empty($_FILES) && $_SERVER['CONTENT_LENGTH'] > 0) {
    $message = "<div class='alert alert-danger'>Error: The uploaded file is too large.</div>";
}

if(isset($_POST['update']))
{
    $season_number = intval($_POST['season_number']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $year = empty($_POST['year']) ? 'NULL' : intval($_POST['year']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    // Check for duplicate season number (excluding current season)
    $check = mysqli_query($conn, "SELECT id FROM seasons WHERE series_id = $series_id AND season_number = $season_number AND id != $id");
    if(mysqli_num_rows($check) > 0) {
        $message = "<div class='alert alert-danger'>Error: Season $season_number already exists for this series.</div>";
    } else {
        $update_sql = "UPDATE seasons SET 
                        season_number=$season_number, 
                        title='$title', 
                        release_year=$year, 
                        description='$description'";

        // Upload Poster if new one provided
        if(!empty($_FILES['poster']['name']))
        {
            $poster = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['poster']['name']);
            $temp = $_FILES['poster']['tmp_name'];
            if(move_uploaded_file($temp, __DIR__ . "/../../uploads/".$poster)) {
                $update_sql .= ", poster='$poster'";
                // Delete old if exists
                if(!empty($season['poster']) && file_exists(__DIR__ . "/../../uploads/".$season['poster'])) {
                    unlink(__DIR__ . "/../../uploads/".$season['poster']);
                }
            }
        }

        $update_sql .= " WHERE id = $id";

        if(mysqli_query($conn, $update_sql))
        {
            $message = "<div class='alert alert-success'>Season Updated Successfully! <a href='series_details.php?id=$series_id'>Back to Series</a></div>";
            $season_query = mysqli_query($conn, "SELECT * FROM seasons WHERE id = $id");
            $season = mysqli_fetch_assoc($season_query);
        }
        else
        {
            $message = "<div class='alert alert-danger'>Error: ".mysqli_error($conn)."</div>";
        }
    }
}
?>

<div class="row justify-content-center mb-5">
    <div class="col-md-8 col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold m-0 text-light">✏️ Edit Season</h2>
            <a href="series_details.php?id=<?php echo $series_id; ?>" class="btn btn-outline-secondary btn-sm">← Back</a>
        </div>

        <?php echo $message; ?>

        <div class="card p-4">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update" value="1">
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Season Number</label>
                        <input type="number" name="season_number" class="form-control" min="1" value="<?php echo htmlspecialchars($season['season_number']); ?>" required>
                    </div>
                    
                    <div class="col-md-8 mb-3">
                        <label class="form-label text-light">Season Title (Optional)</label>
                        <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($season['title'] ?? ''); ?>">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Release Year (Optional)</label>
                        <input type="number" name="year" class="form-control" min="1900" max="2100" value="<?php echo htmlspecialchars($season['release_year'] ?? ''); ?>">
                    </div>
                    
                    <div class="col-md-8 mb-3">
                        <label class="form-label text-light">Poster / Thumbnail (Optional)</label>
                        <input type="file" name="poster" class="form-control" accept="image/*">
                        <?php if(!empty($season['poster'])): ?>
                            <small class="text-info d-block mt-1">Current poster will be replaced if a new one is uploaded.</small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label text-light">Description (Optional)</label>
                    <textarea name="description" rows="3" class="form-control"><?php echo htmlspecialchars($season['description'] ?? ''); ?></textarea>
                </div>

                <button type="submit" class="btn btn-warning w-100 py-2 fw-bold">Update Season</button>
            </form>
        </div>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
