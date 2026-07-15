<?php
include "navbar.php";
include "config/database.php";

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
    $whereClauses[] = "industry = '$industry'";
}

$sql = "SELECT * FROM movies";
if(count($whereClauses) > 0) {
    $sql .= " WHERE " . implode(" AND ", $whereClauses);
}
$sql .= " ORDER BY id DESC";

$result = mysqli_query($conn, $sql);
?>

<div class="row align-items-center mb-5">
    <div class="col-md-6 mb-3 mb-md-0">
        <h2 class="fw-bold mb-1">🎬 Explore Movies & Series</h2>
        <p class="text-muted mb-0">Discover your next favorite show.</p>
    </div>
    
    <div class="col-md-6">
        <form method="GET">
            <div class="input-group shadow-sm">
                <?php if(isset($_GET['industry'])): ?>
                <input type="hidden" name="industry" value="<?php echo htmlspecialchars($_GET['industry']); ?>">
                <?php endif; ?>
                <input type="text" name="search" class="form-control border-0" placeholder="Search by title or genre..." value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                <button class="btn btn-primary px-4" type="submit">Search</button>
                <?php if(isset($_GET['search']) || isset($_GET['industry'])): ?>
                <a href="index.php" class="btn btn-secondary px-3">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="mb-4 d-flex flex-wrap gap-2">
    <?php $current_industry = isset($_GET['industry']) ? $_GET['industry'] : ''; ?>
    <a href="index.php<?php echo isset($_GET['search']) && $_GET['search'] != '' ? '?search='.urlencode($_GET['search']) : ''; ?>" class="btn btn-<?php echo $current_industry == '' ? 'primary' : 'outline-primary'; ?>">All Movies</a>
    
    <a href="index.php?industry=Hollywood<?php echo isset($_GET['search']) && $_GET['search'] != '' ? '&search='.urlencode($_GET['search']) : ''; ?>" class="btn btn-<?php echo $current_industry == 'Hollywood' ? 'primary' : 'outline-primary'; ?>">Hollywood</a>
    
    <a href="index.php?industry=Bollywood<?php echo isset($_GET['search']) && $_GET['search'] != '' ? '&search='.urlencode($_GET['search']) : ''; ?>" class="btn btn-<?php echo $current_industry == 'Bollywood' ? 'primary' : 'outline-primary'; ?>">Bollywood</a>
</div>

<div class="row">
<?php
if(mysqli_num_rows($result) > 0)
{
    while($row = mysqli_fetch_assoc($result))
    {
        // Handle empty posters elegantly
        $posterPath = !empty($row['poster']) ? "uploads/".$row['poster'] : "https://via.placeholder.com/400x600/1f2833/c5c6c7?text=No+Poster";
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
                
                <p class="card-text text-muted" style="font-size: 0.9rem;">
                    <?php echo htmlspecialchars(substr($row['description'], 0, 80)) . (strlen($row['description']) > 80 ? '...' : ''); ?>
                </p>
                
                <div class="mt-auto d-grid gap-2">
                    <a href="movie_details.php?id=<?php echo $row['id']; ?>" class="btn btn-primary btn-sm">🎬 Details</a>
                    <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                    <div class="btn-group w-100">
                        <a href="edit_movie.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                        <a href="delete_movie.php?id=<?php echo $row['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this movie?')">Delete</a>
                    </div>
                    <?php endif; ?>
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
        <p>Try searching for something else or add a new movie.</p>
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