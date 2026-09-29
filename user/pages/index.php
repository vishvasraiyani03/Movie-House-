<?php
require_once __DIR__ . '/../../middleware/user_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

$sub_user = null;
if (isset($_SESSION['user_id'])) {
    $u_id = $_SESSION['user_id'];
    require_once __DIR__ . "/../../services/subscription_helper.php";
    $active_sub = getUserActiveSubscription($conn, $u_id);
    
    $sub_query = mysqli_query($conn, "SELECT name as username, email FROM users WHERE id='$u_id'");
    if($sub_query && mysqli_num_rows($sub_query) > 0) {
        $sub_user = mysqli_fetch_assoc($sub_query);
        $sub_user['is_subscribed'] = $active_sub ? 1 : 0;
        if ($active_sub) {
            $sub_user['subscription_expires_at'] = $active_sub['end_date'];
            $sub_user['plan_name'] = $active_sub['plan_name'] ?? 'Custom Plan';
        }
    }
}

// Search and Filter
$whereClauses = [];

if(isset($_GET['search']) && !empty($_GET['search']))
{
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $whereClauses[] = "(title LIKE '%$search%' OR genre LIKE '%$search%')";
}

if(isset($_GET['industry']) && !empty($_GET['industry']))
{
    $industry = mysqli_real_escape_string($conn, $_GET['industry']);
    $whereClauses[] = "industry LIKE '%$industry%'";
}

if(isset($_GET['genre']) && !empty($_GET['genre']))
{
    $genre_filter = mysqli_real_escape_string($conn, $_GET['genre']);
    $whereClauses[] = "genre LIKE '%$genre_filter%'";
}

$sql = "SELECT * FROM movies";
if(count($whereClauses) > 0) {
    $sql .= " WHERE " . implode(" AND ", $whereClauses);
}
$sql .= " ORDER BY id DESC";

$result = mysqli_query($conn, $sql);

// Fetch Series
$sql_series = "SELECT * FROM series";
if(count($whereClauses) > 0) {
    $sql_series .= " WHERE " . implode(" AND ", $whereClauses);
}
$sql_series .= " ORDER BY id DESC";

$series_result = mysqli_query($conn, $sql_series);
?>

<style>
    body {
        background-image: linear-gradient(rgba(11, 12, 16, 0.85), rgba(11, 12, 16, 1)), url('https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?q=80&w=2070&auto=format&fit=crop');
        background-size: cover;
        background-position: center;
        background-attachment: fixed;
    }
</style>

<?php if ($sub_user && $sub_user['is_subscribed'] == 1): ?>
<div class="card bg-dark border-success shadow-lg mb-5" style="border-radius: 1rem; overflow: hidden; border-width: 2px;">
    <div class="row g-0">
        <div class="col-md-8 p-4">
            <h4 class="text-light fw-bold mb-1">
                <span style="color: gold;">👑</span> Premium Member
            </h4>
            <p class="text-muted mb-3">Welcome back! You have full access to all HD movies and series.</p>
            <div class="d-flex flex-wrap gap-4">
                <div>
                    <span class="text-muted small d-block">Subscriber</span>
                    <span class="text-white fw-semibold fs-5"><?php echo htmlspecialchars($sub_user['username']); ?></span>
                </div>
                <div>
                    <span class="text-muted small d-block">Email</span>
                    <span class="text-white fw-semibold fs-5"><?php echo htmlspecialchars($sub_user['email']); ?></span>
                </div>
                <div>
                    <span class="text-muted small d-block">Valid Until</span>
                    <span class="text-success fw-bold fs-5"><?php echo date('M j, Y h:i A', strtotime($sub_user['subscription_expires_at'])); ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-4 d-none d-md-flex align-items-center justify-content-center bg-success bg-opacity-10 border-start border-success border-opacity-25">
            <span style="font-size: 5rem; opacity: 0.8; color: #198754;">✔️</span>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row align-items-center mb-5">
    <div class="col-md-6 mb-3 mb-md-0 d-flex flex-wrap align-items-center gap-3">
        <div>
            <h2 class="fw-bold mb-1">🎬 Explore Movies & Series</h2>
            <p class="text-muted mb-0">Discover your next favorite show.</p>
        </div>
    </div>
    
    <div class="col-md-6">
        <form method="GET">
            <div class="input-group shadow-sm">
                <?php if(isset($_GET['industry'])): ?>
                <input type="hidden" name="industry" value="<?php echo htmlspecialchars($_GET['industry']); ?>">
                <?php endif; ?>
                <?php if(isset($_GET['genre'])): ?>
                <input type="hidden" name="genre" value="<?php echo htmlspecialchars($_GET['genre']); ?>">
                <?php endif; ?>
                <input type="text" name="search" class="form-control border-0" placeholder="Search by title or genre..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button class="btn btn-primary px-4" type="submit">Search</button>
                <?php if(isset($_GET['search']) || isset($_GET['industry']) || isset($_GET['genre'])): ?>
                <a href="index.php" class="btn btn-secondary px-3">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="mb-4 d-flex flex-wrap gap-2">
    <?php 
        $current_industry = isset($_GET['industry']) ? $_GET['industry'] : ''; 
        $current_genre = isset($_GET['genre']) ? $_GET['genre'] : ''; 
        
        if (!function_exists('buildUrl')) {
            function buildUrl($updateParams = []) {
                $params = $_GET;
                foreach($updateParams as $key => $value) {
                    if($value === null) {
                        unset($params[$key]);
                    } else {
                        $params[$key] = $value;
                    }
                }
                return 'index.php' . (!empty($params) ? '?' . http_build_query($params) : '');
            }
        }
    ?>
    <a href="<?php echo buildUrl(['industry' => null]); ?>" class="btn btn-<?php echo $current_industry == '' ? 'primary' : 'outline-primary'; ?>">All Movies</a>
    <a href="<?php echo buildUrl(['industry' => 'Hollywood']); ?>" class="btn btn-<?php echo $current_industry == 'Hollywood' ? 'danger' : 'outline-danger'; ?>">Hollywood</a>
    <a href="<?php echo buildUrl(['industry' => 'Bollywood']); ?>" class="btn btn-<?php echo $current_industry == 'Bollywood' ? 'success' : 'outline-success'; ?>">Bollywood</a>

    <div class="dropdown">
        <button class="btn btn-<?php echo $current_genre != '' ? 'warning' : 'outline-warning'; ?> dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <?php echo $current_genre != '' ? htmlspecialchars($current_genre) : 'Genre'; ?>
        </button>
        <ul class="dropdown-menu">
            <li><a class="dropdown-item" href="<?php echo buildUrl(['genre' => null]); ?>">All Genres</a></li>
            <?php
            $genres = ['Action', 'Adventure', 'Comedy', 'Drama', 'Fantasy', 'Horror', 'Romance', 'Sci-Fi', 'Thriller', 'Animation'];
            foreach($genres as $g) {
                $active = ($current_genre == $g) ? ' active' : '';
                echo '<li><a class="dropdown-item'.$active.'" href="'.buildUrl(['genre' => $g]).'">'.$g.'</a></li>';
            }
            ?>
        </ul>
    </div>
</div>

<div class="row">
<?php
if(mysqli_num_rows($result) > 0)
{
    while($row = mysqli_fetch_assoc($result))
    {
        // Handle empty posters elegantly
        $posterPath = !empty($row['poster']) ? "../../uploads/".$row['poster'] : "https://via.placeholder.com/400x600/1f2833/c5c6c7?text=No+Poster";
?>
    <div class="col-md-4 col-lg-3 mb-4 d-flex align-items-stretch">
        <div class="card w-100 h-100">
            <img src="<?php echo $posterPath; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($row['title']); ?>">
            
            <div class="card-body d-flex flex-column">
                <h4 class="card-title text-light fw-bold text-truncate" title="<?php echo htmlspecialchars($row['title']); ?>">
                    <?php echo htmlspecialchars($row['title']); ?>
                </h4>
                
                <div class="mb-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($row['genre']); ?></span>
                        <?php if(isset($row['industry']) && !empty($row['industry'])): ?>
                        <span class="badge bg-info text-dark ms-1"><?php echo htmlspecialchars($row['industry']); ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="text-accent fw-bold" style="color: var(--accent-color);"><?php echo htmlspecialchars($row['release_year']); ?></span>
                </div>
                
                <p class="card-text text-white" style="font-size: 0.9rem;">
                    <?php echo htmlspecialchars(substr($row['description'], 0, 80)) . (strlen($row['description']) > 80 ? '...' : ''); ?>
                </p>
                
                <div class="mt-auto d-grid gap-2">
                    <a href="movie_details.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">🎬 Details</a>
                </div>
            </div>
        </div>
    </div>
<?php
    }
}
else
{
?>
    <div class="col-12 text-center py-5">
        <h4 class="text-muted">No movies found.</h4>
        <p>Try searching for something else.</p>
    </div>
<?php
}
?>
</div>

<div class="row align-items-center mt-5 mb-4">
    <div class="col-12">
        <h2 class="fw-bold mb-1">📺 Explore TV Series</h2>
    </div>
</div>

<div class="row mb-5">
<?php
if(mysqli_num_rows($series_result) > 0)
{
    while($row = mysqli_fetch_assoc($series_result))
    {
        $posterPath = !empty($row['poster']) ? "../../uploads/".$row['poster'] : "https://via.placeholder.com/400x600/1f2833/c5c6c7?text=No+Poster";
?>
    <div class="col-md-4 col-lg-3 mb-4 d-flex align-items-stretch">
        <div class="card w-100 h-100">
            <img src="<?php echo $posterPath; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($row['title']); ?>">
            
            <div class="card-body d-flex flex-column">
                <h4 class="card-title text-light fw-bold text-truncate" title="<?php echo htmlspecialchars($row['title']); ?>">
                    <?php echo htmlspecialchars($row['title']); ?>
                </h4>
                
                <div class="mb-3 d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($row['genre']); ?></span>
                        <?php if(isset($row['industry']) && !empty($row['industry'])): ?>
                        <span class="badge bg-info text-dark ms-1"><?php echo htmlspecialchars($row['industry']); ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="text-accent fw-bold" style="color: var(--accent-color);"><?php echo htmlspecialchars($row['release_year']); ?></span>
                </div>
                
                <p class="card-text text-white" style="font-size: 0.9rem;">
                    <?php echo htmlspecialchars(substr($row['description'], 0, 80)) . (strlen($row['description']) > 80 ? '...' : ''); ?>
                </p>
                
                <div class="mt-auto d-grid gap-2">
                    <a href="series_details.php?id=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm border-0 text-dark fw-bold">📺 View Series</a>
                </div>
            </div>
        </div>
    </div>
<?php
    }
}
else
{
?>
    <div class="col-12 text-center py-5">
        <h4 class="text-muted">No TV series found.</h4>
    </div>
<?php
}
?>
</div>

</div> <!-- Closes container from navbar.php -->

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
