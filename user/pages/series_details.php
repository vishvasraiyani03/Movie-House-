<?php
require_once __DIR__ . '/../../middleware/user_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

if(!isset($_GET['id'])) {
    header("Location:index.php");
    exit();
}

$id = intval($_GET['id']);
$result = mysqli_query($conn, "SELECT * FROM series WHERE id='$id'");

if(mysqli_num_rows($result) == 0) {
    echo "<div class='container mt-5'><h3 class='text-light'>Series Not Found</h3></div>";
    include __DIR__ . '/../layouts/footer.php';
    exit();
}

$series = mysqli_fetch_assoc($result);

// Check Subscription
if (isset($_SESSION['user_id'])) {
    $u_id = $_SESSION['user_id'];
    require_once __DIR__ . "/../../services/subscription_helper.php";
    $active_sub = getUserActiveSubscription($conn, $u_id);
    $_SESSION['is_subscribed'] = $active_sub ? 1 : 0;
}

// Fetch Seasons & Episodes
$seasons_query = mysqli_query($conn, "SELECT * FROM seasons WHERE series_id = $id ORDER BY season_number ASC");
$seasons = [];
while($season = mysqli_fetch_assoc($seasons_query)) {
    $season_id = $season['id'];
    $episodes_query = mysqli_query($conn, "SELECT * FROM episodes WHERE season_id = $season_id ORDER BY episode_number ASC");
    $episodes = [];
    while($episode = mysqli_fetch_assoc($episodes_query)) {
        $episodes[] = $episode;
    }
    $season['episodes'] = $episodes;
    $seasons[] = $season;
}
?>

<div class="row mt-4 mb-5">
    <div class="col-md-4 mb-4">
        <?php $posterPath = !empty($series['poster']) ? "../../uploads/".$series['poster'] : "https://via.placeholder.com/400x600/1f2833/c5c6c7?text=No+Poster"; ?>
        <img src="<?php echo $posterPath; ?>" class="img-fluid rounded shadow-lg w-100 border border-secondary" style="object-fit: cover;">
    </div>
    
    <div class="col-md-8">
        <h1 class="fw-bold text-light mb-3"><?php echo htmlspecialchars($series['title']); ?></h1>
        
        <div class="d-flex align-items-center mb-4 gap-3">
            <span class="badge bg-primary fs-6 py-2 px-3"><?php echo htmlspecialchars($series['genre']); ?></span>
            <span class="text-light fw-semibold fs-5"><i class="text-accent">📅</i> <?php echo htmlspecialchars($series['release_year']); ?></span>
            <span class="badge <?php echo $series['status'] == 'Ongoing' ? 'bg-success' : 'bg-secondary'; ?> fs-6 py-2 px-3"><?php echo htmlspecialchars($series['status']); ?></span>
        </div>
        
        <h5 class="text-light border-bottom border-secondary pb-2 mb-3">Synopsis</h5>
        <p class="text-white" style="line-height: 1.8; font-size: 1.1rem;">
            <?php echo nl2br(htmlspecialchars($series['description'])); ?>
        </p>
        
        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
        </div>
    </div>
</div>

<hr class="border-secondary mb-5">

<div class="row mb-5">
    <div class="col-12">
        <h3 class="text-light fw-bold mb-4">Seasons & Episodes</h3>
        
        <?php if(count($seasons) == 0): ?>
            <div class="alert bg-dark border-secondary text-muted text-center py-4">No seasons or episodes available yet.</div>
        <?php else: ?>
            <ul class="nav nav-pills flex-row flex-nowrap overflow-auto mb-4 pb-2" id="seasons-tab" role="tablist" style="white-space: nowrap; -webkit-overflow-scrolling: touch;">
                <?php foreach($seasons as $index => $season): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo $index === 0 ? 'active' : ''; ?> text-light bg-dark border border-secondary me-3 px-4 py-2" id="season-<?php echo $season['id']; ?>-tab" data-bs-toggle="pill" data-bs-target="#season-<?php echo $season['id']; ?>" type="button" role="tab" aria-controls="season-<?php echo $season['id']; ?>" aria-selected="<?php echo $index === 0 ? 'true' : 'false'; ?>" style="border-radius: 50rem;">
                        <span class="fw-bold fs-6">Season <?php echo $season['season_number']; ?> <?php echo !empty($season['title']) ? ' - ' . htmlspecialchars($season['title']) : ''; ?></span>
                        <span class="badge bg-info text-dark ms-2"><?php echo count($season['episodes']); ?> Episodes</span>
                    </button>
                </li>
                <?php endforeach; ?>
            </ul>

            <div class="tab-content" id="seasons-tabContent">
                <?php foreach($seasons as $index => $season): ?>
                <div class="tab-pane fade <?php echo $index === 0 ? 'show active' : ''; ?>" id="season-<?php echo $season['id']; ?>" role="tabpanel" aria-labelledby="season-<?php echo $season['id']; ?>-tab">
                    
                    <?php if(!empty($season['description'])): ?>
                        <p class="text-light opacity-75 mb-4"><?php echo nl2br(htmlspecialchars($season['description'])); ?></p>
                    <?php endif; ?>

                    <?php if(count($season['episodes']) > 0): ?>
                        <div class="list-group">
                            <?php foreach($season['episodes'] as $ep): ?>
                            <div class="list-group-item bg-dark border-secondary text-light d-flex justify-content-between align-items-center flex-wrap gap-3 py-3">
                                <div class="d-flex align-items-center gap-3">
                                    <?php if(!empty($ep['thumbnail'])): ?>
                                        <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $ep['thumbnail']; ?>" width="120" class="rounded d-none d-md-block" style="object-fit: cover;">
                                    <?php endif; ?>
                                    <div>
                                        <h5 class="mb-1 fw-bold">
                                            <span class="text-muted me-2"><?php echo $ep['episode_number']; ?>.</span>
                                            <?php echo htmlspecialchars($ep['title']); ?>
                                        </h5>
                                        <p class="mb-1 text-light opacity-75 small"><?php echo htmlspecialchars($ep['description'] ?? ''); ?></p>
                                        <small class="text-muted">
                                            <?php echo !empty($ep['duration']) ? htmlspecialchars($ep['duration']) . ' • ' : ''; ?>
                                            <?php echo !empty($ep['release_date']) ? date('M j, Y', strtotime($ep['release_date'])) : ''; ?>
                                        </small>
                                    </div>
                                </div>
                                
                                <div>
                                    <?php if($ep['status'] == 'Available'): ?>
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
                                        <button type="button" class="btn btn-success fw-bold px-4 play-episode-btn" data-bs-toggle="modal" data-bs-target="<?php echo $target_modal; ?>" data-episode-id="<?php echo $ep['id']; ?>" data-episode-title="<?php echo htmlspecialchars($ep['title']); ?>" data-video-file="<?php echo htmlspecialchars($ep['video_file'] ?? ''); ?>">
                                            <i class="fas fa-play me-2"></i> Play
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-secondary disabled px-4">Upcoming</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-3 border border-secondary rounded bg-dark">Episodes coming soon.</div>
                    <?php endif; ?>

                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.nav-pills .nav-link {
    transition: all 0.2s ease-in-out;
}
.nav-pills .nav-link:hover {
    background-color: #2c3136 !important;
}
.nav-pills .nav-link.active {
    background-color: #198754 !important;
    color: #fff !important;
    border-color: #198754 !important;
}
/* Custom scrollbar for horizontal pills container */
.nav-pills::-webkit-scrollbar {
    height: 6px;
}
.nav-pills::-webkit-scrollbar-track {
    background: #212529;
    border-radius: 10px;
}
.nav-pills::-webkit-scrollbar-thumb {
    background: #495057;
    border-radius: 10px;
}
</style>

</div> <!-- Closes container -->

<!-- Login Prompt Modal -->
<div class="modal fade" id="loginPromptModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content bg-dark border-secondary text-center">
      <div class="modal-header border-0 pb-0">
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <h4 class="text-light fw-bold mb-3">Login Required</h4>
        <p class="text-muted mb-4">You need to log in to watch episodes.</p>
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
        <p class="text-muted mb-4">You need a subscription to watch episodes. Upgrade your account today for unlimited access!</p>
        <a href="subscribe.php" class="btn btn-success w-100 py-2 fw-bold">View Subscription Plans</a>
      </div>
    </div>
  </div>
</div>

<!-- Video Modal -->
<div class="modal fade" id="videoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content bg-dark border-secondary">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title text-light fw-bold" id="videoModalTitle">Watch Episode</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-0 mt-3 position-relative">
          <div id="video-error" class="position-absolute w-100 h-100 d-none flex-column justify-content-center align-items-center rounded bg-black" style="top: 0; left: 0; z-index: 10; border: 1px solid #dc3545; min-height: 250px;">
              <i class="fs-1 mb-2">⚠️</i>
              <h5 class="m-0 text-danger text-center px-3" id="video-error-text">Failed to load video</h5>
              <p class="text-muted small mt-2">The video file might be missing or unsupported.</p>
          </div>
          <video id="episode-player" controls class="w-100 rounded-bottom shadow-sm" style="max-height: 80vh;" preload="metadata">
              <source id="episode-source" src="">
              Your browser does not support the video tag.
          </video>
      </div>
    </div>
  </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const videoPlayer = document.getElementById('episode-player');
        const videoSource = document.getElementById('episode-source');
        const modalTitle = document.getElementById('videoModalTitle');
        const errorOverlay = document.getElementById('video-error');
        const errorText = document.getElementById('video-error-text');
        const videoModalEl = document.getElementById('videoModal');

        const playBtns = document.querySelectorAll('.play-episode-btn');
        playBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                if(this.getAttribute('data-bs-target') !== '#videoModal') return;
                
                const epId = this.getAttribute('data-episode-id');
                const title = this.getAttribute('data-episode-title');
                const videoFile = this.getAttribute('data-video-file');
                
                if(!videoFile) {
                    displayError("Video file not uploaded yet.");
                    return;
                }
                
                modalTitle.textContent = "Watch: " + title;
                videoSource.src = "stream_episode.php?id=" + epId;
                videoPlayer.load();
                
                // Hide error if previously shown
                errorOverlay.classList.add('d-none');
                errorOverlay.classList.remove('d-flex');
                videoPlayer.style.display = 'block';
            });
        });

        if (videoModalEl && videoPlayer) {
            videoModalEl.addEventListener('shown.bs.modal', function () {
                if(videoSource.src) {
                    videoPlayer.play().catch(e => console.log("Autoplay prevented:", e));
                }
            });
            videoModalEl.addEventListener('hidden.bs.modal', function () {
                videoPlayer.pause();
                videoSource.src = "";
            });
        }

        if(videoPlayer) {
            videoPlayer.querySelector('source').addEventListener('error', showError);
            videoPlayer.addEventListener('error', showError, true);
        }

        function showError(e) {
            if(!videoSource.src) return;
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
            displayError(msg);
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
