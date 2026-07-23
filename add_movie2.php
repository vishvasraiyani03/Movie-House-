<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'){
    header("Location: index.php");
    exit();
}
include "navbar.php";
include "config/database.php";

$message = "";

if(isset($_POST['save']))
{
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $genre = mysqli_real_escape_string($conn, $_POST['genre']);
    $industry = mysqli_real_escape_string($conn, $_POST['industry']);
    $year = mysqli_real_escape_string($conn, $_POST['year']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $movie_link = mysqli_real_escape_string($conn, $_POST['movie_link']);

    // Upload Poster
    $poster = "";
    if(!empty($_FILES['poster']['name']))
    {
        // Add timestamp to prevent overwriting files with the same name
        $poster = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['poster']['name']);
        $temp = $_FILES['poster']['tmp_name'];
        move_uploaded_file($temp, "uploads/".$poster);
    }

    // Upload Video
    $video_file = "";
    if(!empty($_FILES['video_file']['name']))
    {
        $video_file = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['video_file']['name']);
        $temp = $_FILES['video_file']['tmp_name'];
        if(!is_dir('uploads/videos')) mkdir('uploads/videos', 0777, true);
        move_uploaded_file($temp, "uploads/videos/".$video_file);
    }

    $sql = "INSERT INTO movies (title, genre, industry, release_year, description, poster, movie_link, video_file)
            VALUES ('$title', '$genre', '$industry', '$year', '$description', '$poster', '$movie_link', '$video_file')";

    if(mysqli_query($conn, $sql))
    {
        $message = "<div class='alert alert-success'>Movie Added Successfully!</div>";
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
            <h2 class="fw-bold m-0 text-light">🎬 Add New Movie</h2>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">← Back</a>
        </div>

        <?php echo $message; ?>

        <div class="card p-4">
            <form method="POST" enctype="multipart/form-data">
                
                <div class="mb-3">
                    <label class="form-label text-light">Movie Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Inception" required>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Industry</label>
                        <select name="industry" class="form-select" required>
                            <option value="">Select Industry...</option>
                            <option value="Hollywood">Hollywood</option>
                            <option value="Bollywood">Bollywood</option>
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
                        <input type="number" name="year" class="form-control" min="1900" max="2100" placeholder="2023" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Description</label>
                    <textarea name="description" rows="4" class="form-control" placeholder="Brief summary of the movie..." required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Poster Image</label>
                    <input type="file" name="poster" class="form-control" accept="image/*">
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Upload Full Movie/Series Video (MP4)</label>
                    <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm">
                    <small class="text-muted d-block mt-1">Directly upload the video. Make sure your XAMPP upload limits are configured for large files.</small>
                </div>

                <div class="mb-4">
                    <label class="form-label text-light">YouTube Video URL (Full Movie or Trailer)</label>
                    <input type="url" name="movie_link" class="form-control" placeholder="e.g., https://www.youtube.com/watch?v=...">
                    <small class="text-muted d-block mt-1">Paste the full YouTube link to embed the movie, series, or trailer.</small>
                </div>

                <button type="submit" name="save" class="btn btn-success w-100 py-2 fw-bold">Save Movie</button>
            </form>
        </div>
    </div>
</div>

</div> <!-- Closes container from navbar.php -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>