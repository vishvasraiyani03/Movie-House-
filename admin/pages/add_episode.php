<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

if(!isset($_GET['season_id'])) {
    header("Location: manage_series.php");
    exit();
}

$season_id = intval($_GET['season_id']);
$season_query = mysqli_query($conn, "SELECT s.season_number, s.series_id, ser.title as series_title FROM seasons s JOIN series ser ON s.series_id = ser.id WHERE s.id = $season_id");
if(mysqli_num_rows($season_query) == 0) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Season not found.</div></div>";
    include __DIR__ . '/../layouts/footer.php';
    exit();
}
$season_data = mysqli_fetch_assoc($season_query);
$series_id = $season_data['series_id'];

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($_POST) && empty($_FILES) && $_SERVER['CONTENT_LENGTH'] > 0) {
    $message = "<div class='alert alert-danger'>Error: The uploaded file is too large.</div>";
}

if(isset($_POST['save']))
{
    $episode_number = intval($_POST['episode_number']);
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $release_date = empty($_POST['release_date']) ? 'NULL' : "'".mysqli_real_escape_string($conn, $_POST['release_date'])."'";
    $duration = mysqli_real_escape_string($conn, $_POST['duration']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);

    // Check for duplicate episode number
    $check = mysqli_query($conn, "SELECT id FROM episodes WHERE season_id = $season_id AND episode_number = $episode_number");
    if(mysqli_num_rows($check) > 0) {
        $message = "<div class='alert alert-danger'>Error: Episode $episode_number already exists for this season.</div>";
    } else {
        // Thumbnail
        $thumbnail = "";
        if(!empty($_FILES['thumbnail']['name']))
        {
            $thumbnail = time() . "_" . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['thumbnail']['name']);
            $temp = $_FILES['thumbnail']['tmp_name'];
            move_uploaded_file($temp, __DIR__ . "/../../uploads/".$thumbnail);
        }

        // Upload Video
        $video_file = "";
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
                            $video_file = $video_name;
                        } else {
                            $upload_error = true;
                            $message = "<div class='alert alert-danger'>Error: FFmpeg conversion failed.</div>";
                        }
                    } else {
                        $upload_error = true;
                        $message = "<div class='alert alert-danger'>Error: FFmpeg is not installed. Cannot convert .ts file.</div>";
                    }
                } else {
                    $video_file = $uploaded_file;
                }
            }
        }
        elseif(!empty($_FILES['video_file']['name']))
        {
            if ($_FILES['video_file']['error'] != UPLOAD_ERR_OK) {
                $err_code = $_FILES['video_file']['error'];
                $err_msg = "Unknown upload error.";
                if ($err_code == UPLOAD_ERR_INI_SIZE) $err_msg = "The uploaded video exceeds the server's upload size limit (upload_max_filesize).";
                elseif ($err_code == UPLOAD_ERR_FORM_SIZE) $err_msg = "The uploaded video exceeds the form's maximum file size.";
                elseif ($err_code == UPLOAD_ERR_PARTIAL) $err_msg = "The video was only partially uploaded.";
                
                $message = "<div class='alert alert-danger'>Video Upload Error: " . $err_msg . "</div>";
                $upload_error = true;
            } else {
                $temp = $_FILES['video_file']['tmp_name'];
                $mime_type = mime_content_type($temp);
                $ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
                $is_video_mime = (strpos($mime_type, 'video/') === 0 || $mime_type === 'application/x-mpegURL');
                $common_video_exts = ['mp4', 'webm', 'ogg', 'mkv', 'avi', 'mov', 'wmv', 'flv', 'm4v', '3gp', 'ts', 'mpeg', 'mpg'];
                
                $is_ts = ($mime_type === 'video/MP2T' || $mime_type === 'video/mp2t' || $ext === 'ts');
                
                if (!$is_video_mime && !in_array($ext, $common_video_exts)) {
                    $message = "<div class='alert alert-danger'>Error: Unsupported video format (Detected: <strong>" . htmlspecialchars($mime_type) . "</strong>). Please upload a valid video file.</div>";
                    $upload_error = true;
                } else {
                    $base_name = time() . "_" . preg_replace("/[^a-zA-Z0-9]/", "", pathinfo($_FILES['video_file']['name'], PATHINFO_FILENAME));
                    if(!is_dir(__DIR__ . '/../../uploads/videos')) mkdir(__DIR__ . '/../../uploads/videos', 0777, true);
                    
                    if ($is_ts) {
                        $ffmpeg_check = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') ? shell_exec('where ffmpeg 2>NUL') : shell_exec('which ffmpeg 2>/dev/null');
                        if (empty(trim($ffmpeg_check))) {
                            $message = "<div class='alert alert-danger'>Error: FFmpeg is not installed or configured in the system PATH. Cannot convert .ts files without FFmpeg. Please install FFmpeg or upload a valid MP4 file instead.</div>";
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
                                    $video_file = $video_name;
                                } else {
                                    $message = "<div class='alert alert-danger'>Error: FFmpeg conversion failed.</div>";
                                    $upload_error = true;
                                    if (file_exists($ts_path)) unlink($ts_path);
                                    if (file_exists($mp4_path)) unlink($mp4_path);
                                }
                            } else {
                                $message = "<div class='alert alert-danger'>Error: Failed to move uploaded file.</div>";
                                $upload_error = true;
                            }
                        }
                    } else {
                        $ext = $ext ? $ext : 'mp4';
                        $video_name = $base_name . "." . $ext;
                        if(move_uploaded_file($temp, __DIR__ . "/../../uploads/videos/".$video_name)) {
                            $video_file = $video_name;
                        }
                    }
                }
            }
        }

        if (!$upload_error) {
            $sql = "INSERT INTO episodes (season_id, episode_number, title, description, release_date, duration, thumbnail, video_file, status)
                    VALUES ($season_id, $episode_number, '$title', '$description', $release_date, '$duration', '$thumbnail', '$video_file', '$status')";

            if(mysqli_query($conn, $sql))
            {
                $message = "<div class='alert alert-success'>Episode Added Successfully! <a href='series_details.php?id=$series_id'>Back to Series</a></div>";
            }
            else
            {
                $message = "<div class='alert alert-danger'>Error: ".mysqli_error($conn)."</div>";
            }
        }
    }
}
?>

<div class="row justify-content-center mb-5">
    <div class="col-md-8 col-lg-8">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold m-0 text-light">🎬 Add Episode - <?php echo htmlspecialchars($season_data['series_title']) . " (Season " . $season_data['season_number'] . ")"; ?></h2>
            <a href="series_details.php?id=<?php echo $series_id; ?>" class="btn btn-outline-secondary btn-sm">← Back</a>
        </div>

        <?php echo $message; ?>

        <div class="card p-4">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="save" value="1">
                
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label text-light">Episode Number</label>
                        <input type="number" name="episode_number" class="form-control" min="1" required>
                    </div>
                    
                    <div class="col-md-9 mb-3">
                        <label class="form-label text-light">Episode Title</label>
                        <input type="text" name="title" class="form-control" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label text-light">Description (Optional)</label>
                    <textarea name="description" rows="3" class="form-control"></textarea>
                </div>

                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Release Date</label>
                        <input type="date" name="release_date" class="form-control">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Duration (e.g. 45 mins)</label>
                        <input type="text" name="duration" class="form-control">
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label text-light">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="Available">Available</option>
                            <option value="Draft">Draft</option>
                        </select>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-light">Thumbnail / Poster (Optional)</label>
                        <input type="file" name="thumbnail" class="form-control" accept="image/*">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label text-light">Upload Video File</label>
                        <input type="file" name="video_file" id="videoFileInput" class="form-control" accept="video/*,.mkv,.avi,.mov,.wmv,.flv,.ts,.mp4,.webm,.ogg,.m4v,.mpg,.mpeg,.3gp">
                        <input type="hidden" name="uploaded_video_filename" id="uploadedVideoFilename">
                        <div id="uploadProgressContainer" class="mt-2" style="display:none;">
                            <div class="progress" style="height: 20px;">
                                <div id="uploadProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                            </div>
                            <small id="uploadStatusText" class="text-light mt-1 d-block">Uploading...</small>
                        </div>
                    </div>
                </div>

                <button type="submit" id="saveBtn" class="btn btn-success w-100 py-2 fw-bold mt-3">Save Episode</button>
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
                    
                    btn.innerHTML = '⏳ Saving Episode...';
                    this.submit();
                }
            } catch (err) {
                alert('Upload failed: ' + err.message);
                btn.innerHTML = 'Save Episode';
                btn.disabled = false;
                return;
            }
        }
    } else {
        const btn = this.querySelector('button[type="submit"]');
        if (btn) {
            btn.innerHTML = '⏳ Saving...';
            btn.disabled = true;
        }
    }
});
</script>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
