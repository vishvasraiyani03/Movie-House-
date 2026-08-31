<?php
require_once __DIR__ . '/../../middleware/user_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

if(!isset($_GET['id'])) {
    header("Location:index.php");
    exit();
}

$id = $_GET['id'];
$result = mysqli_query($conn, "SELECT * FROM movies WHERE id='$id'");

if(mysqli_num_rows($result) == 0) {
    echo "<div class='container mt-5'><h3 class='text-light'>Movie Not Found</h3></div>";
    exit();
}

$movie = mysqli_fetch_assoc($result);

// Live check for subscription expiration
if (isset($_SESSION['user_id'])) {
    $u_id = $_SESSION['user_id'];
    require_once __DIR__ . "/../../services/subscription_helper.php";
    $active_sub = getUserActiveSubscription($conn, $u_id);
    $_SESSION['is_subscribed'] = $active_sub ? 1 : 0;
}

// Save Review
if(isset($_POST['submit_review'])) {
    // Ensure user_name is available from session
    $user = $_SESSION['user_name'] ?? 'Guest';
    $rating = (int)$_POST['rating'];
    $review = mysqli_real_escape_string($conn, $_POST['review']);

    mysqli_query($conn,"INSERT INTO reviews(movie_id, user_name, rating, review) VALUES('$id', '$user', '$rating', '$review')");

    echo "<script>alert('Review Added Successfully'); window.location='movie_details.php?id=$id';</script>";
}

$reviews = mysqli_query($conn,"SELECT * FROM reviews WHERE movie_id='$id' ORDER BY id DESC");
$reviews_count = $reviews ? mysqli_num_rows($reviews) : 0;
?>

<div class="row mt-4 mb-5">
    <div class="col-md-4 mb-4">
        <?php $posterPath = !empty($movie['poster']) ? "../../uploads/".$movie['poster'] : "https://via.placeholder.com/400x600/1f2833/c5c6c7?text=No+Poster"; ?>
        <img src="<?php echo $posterPath; ?>" class="img-fluid rounded shadow-lg w-100 border border-secondary" style="object-fit: cover;">
    </div>
    
    <div class="col-md-8">
        <h1 class="fw-bold text-light mb-3"><?php echo htmlspecialchars($movie['title']); ?></h1>
        
        <div class="d-flex align-items-center mb-4 gap-3">
            <span class="badge bg-primary fs-6 py-2 px-3"><?php echo htmlspecialchars($movie['genre']); ?></span>
            <span class="text-light fw-semibold fs-5"><i class="text-accent">📅</i> <?php echo htmlspecialchars($movie['release_year']); ?></span>
        </div>
        
        <h5 class="text-light border-bottom border-secondary pb-2 mb-3">Synopsis</h5>
        <p class="text-white" style="line-height: 1.8; font-size: 1.1rem;">
            <?php echo nl2br(htmlspecialchars($movie['description'])); ?>
        </p>
        
        <div class="mt-4 d-flex gap-3">
            <?php 
            $has_uploaded_video = false;
            $video_path = __DIR__ . '/../../uploads/videos/' . $movie['video_file'];
            if(!empty($movie['video_file']) && file_exists($video_path)) {
                $has_uploaded_video = true;
            }
            ?>
            
            <?php if ($has_uploaded_video): ?>
                <?php 
                $target_modal = '#loginPromptModal';
                if(isset($_SESSION['user_id'])) {
                    if(isset($_SESSION['is_subscribed']) && $_SESSION['is_subscribed'] == 1) {
                        $target_modal = '#videoModal';
                    } else {
                        $target_modal = '#subscribeModal';
                    }
                }
                ?>
                <button type="button" class="btn btn-success py-2 px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="<?php echo $target_modal; ?>">
                    <span style="color: #fff;">▶</span> Watch Video
                </button>
            <?php endif; ?>

            <?php 
            $video_id = ''; // Initialize video_id
            if(!empty($movie['movie_link'])): 
                // Extract YouTube Video ID
                $yt_link = $movie['movie_link'];
                if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $yt_link, $match)) {
                    $video_id = $match[1];
                }
            ?>
                <?php if ($video_id): ?>
                    <button type="button" class="btn btn-primary py-2 px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#trailerModal">
                        <span style="color: #0b0c10;">▶</span> Trailer
                    </button>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($movie['movie_link']); ?>" target="_blank" class="btn btn-primary py-2 px-4 shadow-sm fw-bold">
                        <span style="color: #0b0c10;">▶</span> Trailer
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">← Back to Movies</a>
        </div>
    </div>
</div>

<hr class="border-secondary mb-5">

<div class="row">
    <!-- Review Form -->
    <div class="col-md-5 mb-5">
        <div class="card p-4">
            <h4 class="text-light mb-4">Leave a Review</h4>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label text-light">Rating</label>
                    <select name="rating" class="form-select" required>
                        <option value="">Select Rating...</option>
                        <option value="5">⭐⭐⭐⭐⭐ (5/5)</option>
                        <option value="4">⭐⭐⭐⭐ (4/5)</option>
                        <option value="3">⭐⭐⭐ (3/5)</option>
                        <option value="2">⭐⭐ (2/5)</option>
                        <option value="1">⭐ (1/5)</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="form-label text-light">Your Review</label>
                    <textarea name="review" class="form-control" rows="4" placeholder="What did you think of the movie?" required></textarea>
                </div>
                <button type="submit" name="submit_review" class="btn btn-success w-100">Submit Review</button>
            </form>
        </div>
    </div>
    
    <!-- User Reviews -->
    <div class="col-md-7">
        <h4 class="text-light mb-4">User Reviews (<?php echo $reviews_count; ?>)</h4>
        
        <?php if($reviews_count > 0): ?>
            <div class="d-flex flex-column gap-3">
            <?php while($r = mysqli_fetch_assoc($reviews)): ?>
                <div class="card p-3 bg-dark border-secondary">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="text-light m-0 fw-bold">👤 <?php echo htmlspecialchars($r['user_name']); ?></h6>
                        <span class="text-muted small"><?php echo date('M j, Y', strtotime($r['created_at'])); ?></span>
                    </div>
                    <div class="mb-2">
                        <?php 
                        for($i=1; $i<=5; $i++){
                            if($i <= $r['rating']) echo "⭐";
                            else echo "<span class='text-muted'>★</span>";
                        }
                        ?>
                    </div>
                    <p class="text-light m-0 mt-2 fs-6" style="line-height: 1.5;"><?php echo nl2br(htmlspecialchars($r['review'])); ?></p>
                </div>
            <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="alert bg-dark text-muted border-secondary text-center py-4">
                Be the first to review this movie!
            </div>
        <?php endif; ?>
    </div>
</div>

</div>

<!-- Trailer Modal -->
<?php if (!empty($video_id)): ?>
<div class="modal fade" id="trailerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content bg-dark border-secondary">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title text-light fw-bold"><?php echo htmlspecialchars($movie['title']); ?> - Trailer</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0 mt-3">
        <div class="ratio ratio-16x9">
          <iframe id="trailerVideo" src="https://www.youtube.com/embed/<?php echo $video_id; ?>?enablejsapi=1" title="YouTube video player" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
    // Stop video when modal closes
    document.addEventListener("DOMContentLoaded", function() {
        var myModalEl = document.getElementById('trailerModal');
        if (myModalEl) {
            myModalEl.addEventListener('hidden.bs.modal', function () {
                var iframe = document.getElementById('trailerVideo');
                if (iframe) {
                    var iframeSrc = iframe.src;
                    iframe.src = iframeSrc; // Reloading the iframe stops the video
                }
            });
        }
    });
</script>
<?php endif; ?>

<!-- Video Modal -->
<?php if (isset($has_uploaded_video) && $has_uploaded_video): ?>
<div class="modal fade" id="videoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content bg-dark border-secondary">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title text-light fw-bold"><?php echo htmlspecialchars($movie['title']); ?> - Watch Video</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0 mt-3 position-relative">
          <div id="video-error" class="position-absolute w-100 h-100 d-none flex-column justify-content-center align-items-center rounded bg-black" style="top: 0; left: 0; z-index: 10; border: 1px solid #dc3545; min-height: 250px;">
              <i class="fs-1 mb-2">⚠️</i>
              <h5 class="m-0 text-danger text-center px-3" id="video-error-text">Failed to load video</h5>
              <p class="text-muted small mt-2">The video file might be missing or unsupported.</p>
          </div>
          <video id="movie-player" controls class="w-100 rounded-bottom shadow-sm" style="max-height: 80vh;" preload="metadata">
              <source src="stream_video.php?id=<?php echo $id; ?>">
              Your browser does not support the video tag.
          </video>
      </div>
    </div>
  </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const videoPlayer = document.getElementById('movie-player');
        const errorOverlay = document.getElementById('video-error');
        const errorText = document.getElementById('video-error-text');
        const videoSourceUrl = "stream_video.php?id=<?php echo $id; ?>";
        const videoModalEl = document.getElementById('videoModal');

        // Play video when modal opens, pause when it closes
        if (videoModalEl && videoPlayer) {
            videoModalEl.addEventListener('shown.bs.modal', function () {
                videoPlayer.play().catch(e => console.log("Autoplay prevented:", e));
            });
            videoModalEl.addEventListener('hidden.bs.modal', function () {
                videoPlayer.pause();
            });
        }

        // Handle <video> tag errors
        if(videoPlayer) {
            videoPlayer.querySelector('source').addEventListener('error', showError);
            videoPlayer.addEventListener('error', showError, true);
        }

        function showError(e) {
            const error = videoPlayer.error;
            let msg = "Video file not found or format not supported.";
            if (error) {
                switch(error.code) {
                    case error.MEDIA_ERR_ABORTED: msg = "Playback aborted by user."; break;
                    case error.MEDIA_ERR_NETWORK: msg = "Network error while downloading the video."; break;
                    case error.MEDIA_ERR_DECODE: msg = "The video is corrupt or unsupported."; break;
                    case error.MEDIA_ERR_SRC_NOT_SUPPORTED: msg = "Video file not found or access denied."; break;
                }
            }
            
            // Check exact status to give better message
            fetch(videoSourceUrl, { method: 'HEAD' })
                .then(response => {
                    if (response.status === 404) msg = "Video file is missing from the server.";
                    else if (response.status === 403) msg = "You are not authorized to view this video.";
                    else if (response.status === 500) msg = "Server error while reading the video file.";
                    else if (response.status === 200 || response.status === 206) msg = "The video format is unsupported by your browser.";
                    displayError(msg);
                })
                .catch(() => displayError(msg));
        }

        function displayError(msg) {
            if(errorText) errorText.innerText = msg;
            if(errorOverlay) {
                errorOverlay.classList.remove('d-none');
                errorOverlay.classList.add('d-flex');
            }
            if(videoPlayer) videoPlayer.style.display = 'none';
        }
    });
</script>
<?php endif; ?>

<!-- Login Prompt Modal -->
<div class="modal fade" id="loginPromptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark border-secondary text-center">
      <div class="modal-header border-0 pb-0">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <h4 class="text-light fw-bold mb-3">Login Required</h4>
        <p class="text-muted mb-4">You need to log in to watch full movies and series.</p>
        <a href="<?php echo BASE_URL; ?>/auth/login.php" class="btn btn-primary w-100 py-2">Go to Login</a>
      </div>
    </div>
  </div>
</div>

<!-- Subscribe Modal -->
<div class="modal fade" id="subscribeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark border-secondary text-center">
      <div class="modal-header border-0 pb-0">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <h4 class="text-light fw-bold mb-3">Premium Content</h4>
        <p class="text-muted mb-4">You need a subscription to watch uploaded videos. Upgrade your account today for unlimited access!</p>
        <a href="subscribe.php?movie_id=<?php echo $id; ?>" class="btn btn-success w-100 py-2 fw-bold">View Subscription Plans</a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
