<?php
include "navbar.php";
include "config/database.php";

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
        <?php $posterPath = !empty($movie['poster']) ? "uploads/".$movie['poster'] : "https://via.placeholder.com/400x600/1f2833/c5c6c7?text=No+Poster"; ?>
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

        <?php if(!empty($movie['video_file'])): ?>
            <div class="mt-4">
                <h5 class="text-light mb-3">Watch Video</h5>
                <video controls class="w-100 rounded shadow-sm border border-secondary" style="max-height: 450px; background: #000;">
                    <source src="uploads/videos/<?php echo htmlspecialchars($movie['video_file']); ?>" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            </div>
        <?php elseif(!empty($movie['movie_link'])): 
            // Extract YouTube Video ID
            $yt_link = $movie['movie_link'];
            $video_id = '';
            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $yt_link, $match)) {
                $video_id = $match[1];
            }
        ?>
        <div class="mt-4">
            <?php if ($video_id): ?>
                <button type="button" class="btn btn-primary py-2 px-4 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#trailerModal">
                    <span style="color: #0b0c10;">▶</span> Watch Video
                </button>
            <?php else: ?>
                <a href="<?php echo htmlspecialchars($movie['movie_link']); ?>" target="_blank" class="btn btn-outline-info py-2 px-4">
                    Visit Link
                </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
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
                    <p class="text-muted m-0 small"><?php echo nl2br(htmlspecialchars($r['review'])); ?></p>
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>