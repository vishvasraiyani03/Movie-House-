<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($_POST) && empty($_FILES) && $_SERVER['CONTENT_LENGTH'] > 0) {
    $message = "<div class='alert alert-danger'>Error: The uploaded file is too large and exceeds the server's post_max_size configuration.</div>";
}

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
        move_uploaded_file($temp, __DIR__ . "/../../uploads/" . $newPoster);

        if (!empty($poster) && file_exists(__DIR__ . "/../../uploads/" . $poster)) {
            unlink(__DIR__ . "/../../uploads/" . $poster);
        }
        $poster = $newPoster;
    }

    $video_file = $row['video_file'] ?? '';
    $upload_error = false;

    if (!empty($_POST['uploaded_video_filename'])) {
        $uploaded_file = basename($_POST['uploaded_video_filename']);
        $file_path = __DIR__ . "/../../uploads/videos/" . $uploaded_file;
        
        if (file_exists($file_path)) {
            $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
            if ($ext === 'ts') {
                $base_name = pathinfo($file_path, PATHINFO_FILENAME);
                $video_name = $base_name . ".mp4";
                $mp4_path = __DIR__ . "/../../uploads/videos/" . $video_name;
                
                $ffmpeg_check = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? shell_exec('where ffmpeg 2>NUL') : shell_exec('which ffmpeg 2>/dev/null');
                if (!empty(trim($ffmpeg_check))) {
                    set_time_limit(0);
                    $cmd = "ffmpeg -y -i " . escapeshellarg($file_path) . " -c:v libx264 -c:a aac -movflags +faststart " . escapeshellarg($mp4_path) . " 2>&1";
                    exec($cmd, $output, $return_var);
                    if ($return_var === 0 && file_exists($mp4_path)) {
                        unlink($file_path);
                        if (!empty($video_file) && file_exists(__DIR__ . "/../../uploads/videos/" . $video_file)) {
                            unlink(__DIR__ . "/../../uploads/videos/" . $video_file);
                        }
                        $video_file = $video_name;
                    } else {
                        $upload_error = true;
                        $message = "<div class='alert alert-danger'>Error: FFmpeg conversion failed.</div>";
                    }
                } else {
                    $upload_error = true;
                    $message = "<div class='alert alert-danger'>Error: FFmpeg is not installed.</div>";
                }
            } else {
                if (!empty($video_file) && file_exists(__DIR__ . "/../../uploads/videos/" . $video_file)) {
                    unlink(__DIR__ . "/../../uploads/videos/" . $video_file);
                }
                $video_file = $uploaded_file;
            }
        }
    }
    elseif (!empty($_FILES['video_file']['name'])) {
        if ($_FILES['video_file']['error'] != UPLOAD_ERR_OK) {
            $upload_error = true;
            $message = "<div class='alert alert-danger'>Video Upload Error.</div>";
        } else {
            $temp = $_FILES['video_file']['tmp_name'];
            $mime_type = mime_content_type($temp);
            $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
            $is_video_mime = (strpos($mime_type, 'video/') === 0 || $mime_type === 'application/x-mpegURL');
            $common_video_exts = ['mp4', 'webm', 'ogg', 'mkv', 'avi', 'mov', 'wmv', 'flv', 'm4v', '3gp', 'ts', 'mpeg', 'mpg'];
            
            $is_ts = ($mime_type === 'video/MP2T' || $mime_type === 'video/mp2t' || $ext === 'ts');
            
            if (!$is_video_mime && !in_array($ext, $common_video_exts)) {
                $message = "<div class='alert alert-danger'>Error: Unsupported video format.</div>";
                $upload_error = true;
            } else {
                $base_name = time() . "_" . preg_replace("/[^a-zA-Z0-9]/", "", pathinfo($_FILES['video_file']['name'], PATHINFO_FILENAME));
                if(!is_dir(__DIR__ . '/../../uploads/videos')) mkdir(__DIR__ . '/../../uploads/videos', 0777, true);
                
                if ($is_ts) {
                    $ffmpeg_check = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? shell_exec('where ffmpeg 2>NUL') : shell_exec('which ffmpeg 2>/dev/null');
                    if (empty(trim($ffmpeg_check))) {
                        $message = "<div class='alert alert-danger'>Error: FFmpeg is not installed.</div>";
                        $upload_error = true;
                    } else {
                        $video_name = $base_name . ".mp4";
                        $ts_path = __DIR__ . "/../../uploads/videos/" . $base_name . ".ts";
                        $mp4_path = __DIR__ . "/../../uploads/videos/" . $video_name;
                        
                        if(move_uploaded_file($temp, $ts_path)) {
                            set_time_limit(0);
                            $cmd = "ffmpeg -y -i " . escapeshellarg($ts_path) . " -c:v libx264 -c:a aac -movflags +faststart " . escapeshellarg($mp4_path) . " 2>&1";
                            exec($cmd, $output, $return_var);
                            
                            if ($return_var === 0 && file_exists($mp4_path)) {
                                unlink($ts_path);
                                if (!empty($video_file) && file_exists(__DIR__ . "/../../uploads/videos/" . $video_file)) {
                                    unlink(__DIR__ . "/../../uploads/videos/" . $video_file);
                                }
                                $video_file = $video_name;
                            } else {
                                $message = "<div class='alert alert-danger'>Error: FFmpeg conversion failed.</div>";
                                $upload_error = true;
                            }
                        } else {
                            $message = "<div class='alert alert-danger'>Error: Failed to move uploaded file.</div>";
                            $upload_error = true;
                        }
                    }
                } else {
                    $ext = $ext ? $ext : 'mp4';
                    $video_name = $base_name . "." . $ext;
                    if(move_uploaded_file($temp, __DIR__ . "/../../uploads/videos/" . $video_name)) {
                        if (!empty($video_file) && file_exists(__DIR__ . "/../../uploads/videos/" . $video_file)) {
                            unlink(__DIR__ . "/../../uploads/videos/" . $video_file);
                        }
                        $video_file = $video_name;
                    }
                }
            }
        }
    }

    if (!$upload_error) {
        $update = "UPDATE movies SET title='$title', genre='$genre', industry='$industry', release_year='$year', description='$description', poster='$poster', movie_link='$movie_link', video_file='$video_file' WHERE id='$id'";

        if (mysqli_query($conn, $update)) {
            echo "<script>alert('Movie Updated Successfully!'); window.location='index.php';</script>";
        } else {
            $message = "<div class='alert alert-danger'>Failed to update movie.</div>";
        }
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
                <input type="hidden" name="update" value="1">
                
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
                    <label class="form-label text-light">Upload Full Movie/Series Video</label>
                    <input type="file" name="video_file" id="videoFileInput" class="form-control" accept="video/*,.mkv,.avi,.mov,.wmv,.flv,.ts,.mp4,.webm,.ogg,.m4v,.mpg,.mpeg,.3gp">
                    <?php if(!empty($row['video_file'])): ?>
                    <small class="text-info d-block mt-1">Current video: <?php echo htmlspecialchars($row['video_file']); ?></small>
                    <?php endif; ?>
                    <input type="hidden" name="uploaded_video_filename" id="uploadedVideoFilename">
                    <div id="uploadProgressContainer" class="mt-2" style="display:none;">
                        <div class="progress" style="height: 20px;">
                            <div id="uploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                        </div>
                        <small id="uploadStatusText" class="text-light mt-1 d-block">Uploading...</small>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">YouTube Video URL (Full Movie or Trailer)</label>
                    <input type="url" name="movie_link" class="form-control" value="<?php echo htmlspecialchars($row['movie_link']); ?>">
                </div>

                <div class="row align-items-center mb-4">
                    <div class="col-md-4 text-center mb-3 mb-md-0">
                        <label class="form-label text-light d-block">Current Poster</label>
                        <?php if(!empty($row['poster'])): ?>
                            <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $row['poster']; ?>" class="img-thumbnail border-secondary" style="max-height: 150px; background: #1a1a24;">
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

                <button type="submit" id="updateBtn" class="btn btn-warning w-100 py-2 fw-bold text-dark">Update Movie</button>
            </form>
        </div>
    </div>
</div>

<script>
const BASE_URL = "<?php echo BASE_URL; ?>";
document.querySelector('form').addEventListener('submit', async function(e) {
    const videoInput = document.getElementById('videoFileInput');
    const file = videoInput.files[0];
    
    if (file) {
        e.preventDefault();
        
        const btn = this.querySelector('button[type="submit"]');
        if (btn) {
            btn.innerHTML = '⏳ Uploading Video...';
            btn.disabled = true;
        }

        const chunkSize = 50 * 1024 * 1024;
        const totalChunks = Math.ceil(file.size / chunkSize);
        const fileName = Date.now() + "_" + file.name.replace(/[^a-zA-Z0-9.-]/g, "_");
        
        document.getElementById('uploadProgressContainer').style.display = 'block';
        const progressBar = document.getElementById('uploadProgressBar');
        const statusText = document.getElementById('uploadStatusText');

        for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
            const start = chunkIndex * chunkSize;
            const end = Math.min(start + chunkSize, file.size);
            const chunk = file.slice(start, end);
            
            const formData = new FormData();
            formData.append('chunk', chunk);
            formData.append('filename', fileName);
            formData.append('chunkIndex', chunkIndex);
            formData.append('totalChunks', totalChunks);
            
            try {
                const response = await fetch(BASE_URL + '/services/upload_chunk.php', {
                    method: 'POST',
                    body: formData
                });
                
                if (!response.ok) throw new Error('Upload failed');
                
                const result = await response.json();
                
                const percentComplete = Math.round(((chunkIndex + 1) / totalChunks) * 100);
                progressBar.style.width = percentComplete + '%';
                progressBar.textContent = percentComplete + '%';
                statusText.textContent = `Uploading... Chunk ${chunkIndex + 1} of ${totalChunks}`;
                
                if (result.status === 'complete') {
                    document.getElementById('uploadedVideoFilename').value = result.file;
                    videoInput.value = '';
                    
                    btn.innerHTML = '⏳ Updating Movie...';
                    this.submit();
                }
            } catch (err) {
                alert('Upload failed: ' + err.message);
                btn.innerHTML = 'Update Movie';
                btn.disabled = false;
                return;
            }
        }
    } else {
        const btn = this.querySelector('button[type="submit"]');
        if (btn) {
            btn.innerHTML = '⏳ Updating...';
            btn.disabled = true;
        }
    }
});
</script>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
