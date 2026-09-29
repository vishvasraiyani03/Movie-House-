<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

$message = "";

if(!isset($_GET['id'])) {
    header("Location: manage_series.php");
    exit();
}

$id = intval($_GET['id']);
$series_query = mysqli_query($conn, "SELECT * FROM series WHERE id = $id");
if(mysqli_num_rows($series_query) == 0) {
    header("Location: manage_series.php");
    exit();
}
$series = mysqli_fetch_assoc($series_query);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($_POST) && empty($_FILES) && $_SERVER['CONTENT_LENGTH'] > 0) {
    $message = "<div class='alert alert-danger'>Error: The uploaded file is too large.</div>";
}

if(isset($_POST['update']))
{
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $genre = mysqli_real_escape_string($conn, $_POST['genre']);
    $industry = mysqli_real_escape_string($conn, $_POST['industry']);
    $year = mysqli_real_escape_string($conn, $_POST['year']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    $update_sql = "UPDATE series SET 
                    title='$title', 
                    genre='$genre', 
                    industry='$industry', 
                    release_year='$year', 
                    description='$description',
                    status='$status'";

    // Upload Poster if new one is provided
    if(!empty($_FILES['poster']['name']))
    {
        $poster = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['poster']['name']);
        $temp = $_FILES['poster']['tmp_name'];
        if(move_uploaded_file($temp, __DIR__ . "/../../uploads/".$poster)) {
            $update_sql .= ", poster='$poster'";
            // optionally delete old poster here
            if(!empty($series['poster']) && file_exists(__DIR__ . "/../../uploads/".$series['poster'])) {
                unlink(__DIR__ . "/../../uploads/".$series['poster']);
            }
        }
    }

    $update_sql .= " WHERE id = $id";

    if(mysqli_query($conn, $update_sql))
    {
        $message = "<div class='alert alert-success'>Series Updated Successfully!</div>";
        // Refresh series data
        $series_query = mysqli_query($conn, "SELECT * FROM series WHERE id = $id");
        $series = mysqli_fetch_assoc($series_query);
    }
    else
    {
        $message = "<div class='alert alert-danger'>Error: ".mysqli_error($conn)."</div>";
    }
}
?>

<div class="row justify-content-center mb-5">
    <div class="col-md-8 col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold m-0 text-light">✏️ Edit TV Series</h2>
            <a href="manage_series.php" class="btn btn-outline-secondary btn-sm">← Back</a>
        </div>

        <?php echo $message; ?>

        <div class="card p-4">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update" value="1">
                
                <div class="mb-3">
                    <label class="form-label text-light">Series Title</label>
                    <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($series['title']); ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Industry</label>
                        <select name="industry" class="form-select" required>
                            <option value="">Select Industry...</option>
                            <option value="Hollywood" <?php if($series['industry'] == 'Hollywood') echo 'selected'; ?>>Hollywood</option>
                            <option value="Bollywood" <?php if($series['industry'] == 'Bollywood') echo 'selected'; ?>>Bollywood</option>
                            <option value="Anime" <?php if($series['industry'] == 'Anime') echo 'selected'; ?>>Anime</option>
                            <option value="K-Drama" <?php if($series['industry'] == 'K-Drama') echo 'selected'; ?>>K-Drama</option>
                            <option value="Other" <?php if($series['industry'] == 'Other') echo 'selected'; ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Genre</label>
                        <select name="genre" class="form-select" required>
                            <option value="<?php echo htmlspecialchars($series['genre']); ?>" selected><?php echo htmlspecialchars($series['genre']); ?></option>
                            <option>Action</option>
                            <option>Adventure</option>
                            <option>Comedy</option>
                            <option>Drama</option>
                            <option>Fantasy</option>
                            <option>Horror</option>
                            <option>Romance</option>
                            <option>Sci-Fi</option>
                            <option>Thriller</option>
                            <option>Animation</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Release Year</label>
                        <input type="number" name="year" class="form-control" min="1900" max="2100" value="<?php echo htmlspecialchars($series['release_year']); ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Description</label>
                    <textarea name="description" rows="4" class="form-control" required><?php echo htmlspecialchars($series['description']); ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-light">Poster Image</label>
                        <?php if(!empty($series['poster'])): ?>
                            <div class="mb-2">
                                <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $series['poster']; ?>" alt="Poster" style="height: 100px; border-radius: 5px;">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="poster" class="form-control" accept="image/*">
                        <small class="text-muted">Leave empty to keep existing poster.</small>
                    </div>
                    <div class="col-md-6 mb-4">
                        <label class="form-label text-light">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Ongoing" <?php if($series['status'] == 'Ongoing') echo 'selected'; ?>>Ongoing</option>
                            <option value="Completed" <?php if($series['status'] == 'Completed') echo 'selected'; ?>>Completed</option>
                            <option value="Upcoming" <?php if($series['status'] == 'Upcoming') echo 'selected'; ?>>Upcoming</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-warning w-100 py-2 fw-bold">Update Series</button>
            </form>
        </div>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
