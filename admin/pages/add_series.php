<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($_POST) && empty($_FILES) && $_SERVER['CONTENT_LENGTH'] > 0) {
    $message = "<div class='alert alert-danger'>Error: The uploaded file is too large.</div>";
}

if(isset($_POST['save']))
{
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $genre = mysqli_real_escape_string($conn, $_POST['genre']);
    $industry = mysqli_real_escape_string($conn, $_POST['industry']);
    $year = mysqli_real_escape_string($conn, $_POST['year']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // Upload Poster
    $poster = "";
    if(!empty($_FILES['poster']['name']))
    {
        $poster = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['poster']['name']);
        $temp = $_FILES['poster']['tmp_name'];
        if(!is_dir(__DIR__ . '/../../uploads')) mkdir(__DIR__ . '/../../uploads', 0777, true);
        move_uploaded_file($temp, __DIR__ . "/../../uploads/".$poster);
    }

    $sql = "INSERT INTO series (title, genre, industry, release_year, description, poster, status)
            VALUES ('$title', '$genre', '$industry', '$year', '$description', '$poster', '$status')";

    if(mysqli_query($conn, $sql))
    {
        $new_id = mysqli_insert_id($conn);
        $message = "<div class='alert alert-success'>Series Added Successfully! <a href='series_details.php?id=$new_id'>Manage Seasons</a></div>";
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
            <h2 class="fw-bold m-0 text-light">📺 Add New TV Series</h2>
            <a href="manage_series.php" class="btn btn-outline-secondary btn-sm">← Back</a>
        </div>

        <?php echo $message; ?>

        <div class="card p-4">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="save" value="1">
                
                <div class="mb-3">
                    <label class="form-label text-light">Series Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Stranger Things" required>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Industry</label>
                        <select name="industry" class="form-select" required>
                            <option value="">Select Industry...</option>
                            <option value="Hollywood">Hollywood</option>
                            <option value="Bollywood">Bollywood</option>
                            <option value="Anime">Anime</option>
                            <option value="K-Drama">K-Drama</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Genre</label>
                        <select name="genre" class="form-select" required>
                            <option value="">Select Genre...</option>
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
                        <input type="number" name="year" class="form-control" min="1900" max="2100" placeholder="2016" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Description</label>
                    <textarea name="description" rows="4" class="form-control" placeholder="Brief summary of the series..." required></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-light">Poster Image</label>
                        <input type="file" name="poster" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-6 mb-4">
                        <label class="form-label text-light">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Ongoing">Ongoing</option>
                            <option value="Completed">Completed</option>
                            <option value="Upcoming">Upcoming</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2 fw-bold">Save Series</button>
            </form>
        </div>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
