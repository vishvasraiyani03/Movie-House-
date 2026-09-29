<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

if(!isset($_GET['series_id'])) {
    header("Location: manage_series.php");
    exit();
}

$series_id = intval($_GET['series_id']);
$series_query = mysqli_query($conn, "SELECT title FROM series WHERE id = $series_id");
if(mysqli_num_rows($series_query) == 0) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Series not found.</div></div>";
    include __DIR__ . '/../layouts/footer.php';
    exit();
}
$series = mysqli_fetch_assoc($series_query);

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($_POST) && empty($_FILES) && $_SERVER['CONTENT_LENGTH'] > 0) {
    $message = "<div class='alert alert-danger'>Error: The uploaded file is too large.</div>";
}

if(isset($_POST['save']))
{
    $season_number = intval($_POST['season_number']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $year = empty($_POST['year']) ? 'NULL' : intval($_POST['year']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    // Check for duplicate season number
    $check = mysqli_query($conn, "SELECT id FROM seasons WHERE series_id = $series_id AND season_number = $season_number");
    if(mysqli_num_rows($check) > 0) {
        $message = "<div class='alert alert-danger'>Error: Season $season_number already exists for this series.</div>";
    } else {
        // Upload Poster
        $poster = "";
        if(!empty($_FILES['poster']['name']))
        {
            $poster = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['poster']['name']);
            $temp = $_FILES['poster']['tmp_name'];
            move_uploaded_file($temp, __DIR__ . "/../../uploads/".$poster);
        }

        $sql = "INSERT INTO seasons (series_id, season_number, title, release_year, description, poster)
                VALUES ($series_id, $season_number, '$title', $year, '$description', '$poster')";

        if(mysqli_query($conn, $sql))
        {
            $message = "<div class='alert alert-success'>Season Added Successfully! <a href='series_details.php?id=$series_id'>Back to Series</a></div>";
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
            <h2 class="fw-bold m-0 text-light">📺 Add Season to "<?php echo htmlspecialchars($series['title']); ?>"</h2>
            <a href="series_details.php?id=<?php echo $series_id; ?>" class="btn btn-outline-secondary btn-sm">← Back</a>
        </div>

        <?php echo $message; ?>

        <div class="card p-4">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="save" value="1">
                
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Season Number</label>
                        <input type="number" name="season_number" class="form-control" min="1" required>
                    </div>
                    
                    <div class="col-md-8 mb-3">
                        <label class="form-label text-light">Season Title (Optional)</label>
                        <input type="text" name="title" class="form-control" placeholder="e.g. The Beginning">
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Release Year (Optional)</label>
                        <input type="number" name="year" class="form-control" min="1900" max="2100">
                    </div>
                    
                    <div class="col-md-8 mb-3">
                        <label class="form-label text-light">Poster / Thumbnail (Optional)</label>
                        <input type="file" name="poster" class="form-control" accept="image/*">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label text-light">Description (Optional)</label>
                    <textarea name="description" rows="3" class="form-control" placeholder="Brief summary of the season..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Save Season</button>
            </form>
        </div>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
