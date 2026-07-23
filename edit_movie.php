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

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'];
$sql = "SELECT * FROM movies WHERE id='$id'";
$result = mysqli_query($conn, $sql);

if (mysqli_num_rows($result) == 0) {
    echo "<script>alert('Movie not found!'); window.location='index.php';</script>";
    exit();
}

$row = mysqli_fetch_assoc($result);
$message = "";

if (isset($_POST['update'])) {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $genre = mysqli_real_escape_string($conn, $_POST['genre']);
    $industry = mysqli_real_escape_string($conn, $_POST['industry']);
    $year = mysqli_real_escape_string($conn, $_POST['year']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $movie_link = mysqli_real_escape_string($conn, $_POST['movie_link']);
    $poster = $row['poster'];

    if (!empty($_FILES['poster']['name'])) {
        $newPoster = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['poster']['name']);
        $temp = $_FILES['poster']['tmp_name'];
        move_uploaded_file($temp, "uploads/" . $newPoster);

        if (!empty($poster) && file_exists("uploads/" . $poster)) {
            unlink("uploads/" . $poster);
        }
        $poster = $newPoster;
    }

    $video_file = $row['video_file'] ?? '';

    if (!empty($_FILES['video_file']['name'])) {
        $newVideo = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['video_file']['name']);
        $temp = $_FILES['video_file']['tmp_name'];
        if(!is_dir('uploads/videos')) mkdir('uploads/videos', 0777, true);
        move_uploaded_file($temp, "uploads/videos/" . $newVideo);

        if (!empty($video_file) && file_exists("uploads/videos/" . $video_file)) {
            unlink("uploads/videos/" . $video_file);
        }
        $video_file = $newVideo;
    }

    // Include movie_link, industry, and video_file in the update
    $update = "UPDATE movies SET title='$title', genre='$genre', industry='$industry', release_year='$year', description='$description', poster='$poster', movie_link='$movie_link', video_file='$video_file' WHERE id='$id'";

    if (mysqli_query($conn, $update)) {
        echo "<script>alert('Movie Updated Successfully!'); window.location='index.php';</script>";
    } else {
        $message = "<div class='alert alert-danger'>Failed to update movie.</div>";
    }
}
?>

<div class="row justify-content-center mb-5">
    <div class="col-md-8 col-lg-6">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold m-0 text-light">✏️ Edit Movie</h2>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">← Cancel</a>
        </div>

        <?php echo $message; ?>

        <div class="card p-4">
            <form method="POST" enctype="multipart/form-data">
                
                <div class="mb-3">
                    <label class="form-label text-light">Movie Title</label>
                    <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($row['title']); ?>" required>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Industry</label>
                        <select name="industry" class="form-select" required>
                            <?php
                                $industries = ['Hollywood', 'Bollywood'];
                                foreach($industries as $ind) {
                                    $selected = (isset($row['industry']) && $row['industry'] == $ind) ? "selected" : "";
                                    echo "<option value='$ind' $selected>$ind</option>";
                                }
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Genre</label>
                        <select name="genre" class="form-select" required>
                            <?php 
                                $genres = ['Action', 'Adventure', 'Comedy', 'Drama', 'Fantasy', 'Horror', 'Romance', 'Sci-Fi', 'Thriller', 'Animation'];
                                foreach($genres as $g){
                                    $selected = ($row['genre'] == $g) ? "selected" : "";
                                    echo "<option value='$g' $selected>$g</option>";
                                }
                            ?>
                        </select>
                    </div>
                    
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Release Year</label>
                        <input type="number" name="year" class="form-control" min="1900" max="2100" value="<?php echo htmlspecialchars($row['release_year']); ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Description</label>
                    <textarea name="description" rows="5" class="form-control" required><?php echo htmlspecialchars($row['description']); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Upload Full Movie/Series Video (MP4)</label>
                    <input type="file" name="video_file" class="form-control" accept="video/mp4,video/webm">
                    <?php if(!empty($row['video_file'])): ?>
                    <small class="text-info d-block mt-1">Current video: <?php echo htmlspecialchars($row['video_file']); ?></small>
                    <?php else: ?>
                    <small class="text-muted d-block mt-1">Upload the actual video. Make sure your XAMPP upload limits allow large files.</small>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">YouTube Video URL (Full Movie or Trailer)</label>
                    <input type="url" name="movie_link" class="form-control" value="<?php echo htmlspecialchars($row['movie_link']); ?>" placeholder="e.g., https://www.youtube.com/watch?v=...">
                    <small class="text-muted d-block mt-1">Paste the full YouTube link to embed the movie, series, or trailer.</small>
                </div>

                <div class="row align-items-center mb-4">
                    <div class="col-md-4 text-center mb-3 mb-md-0">
                        <label class="form-label text-light d-block">Current Poster</label>
                        <?php if(!empty($row['poster'])): ?>
                            <img src="uploads/<?php echo $row['poster']; ?>" class="img-thumbnail border-secondary" style="max-height: 150px; background: #1a1a24;">
                        <?php else: ?>
                            <span class="text-muted small">No Poster</span>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label text-light">Upload New Poster</label>
                        <input type="file" name="poster" class="form-control" accept="image/*">
                        <small class="text-muted d-block mt-1">Leave empty to keep the current poster.</small>
                    </div>
                </div>

                <button type="submit" name="update" class="btn btn-warning w-100 py-2 fw-bold text-dark">Update Movie</button>
            </form>
        </div>
    </div>
</div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>