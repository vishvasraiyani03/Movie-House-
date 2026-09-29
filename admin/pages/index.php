<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

// Fetch overall stats
$total_movies = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM movies"))['c'];
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM users WHERE role='user'"))['c'];
$total_reviews = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM reviews"))['c'];

$total_series = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM series"))['c'];
$total_seasons = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM seasons"))['c'];
$total_episodes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM episodes"))['c'];

// Fetch all active subscribers for Admins
$admin_subscribers = [];
$sub_res = mysqli_query($conn, "SELECT u.id, u.name as username, u.email, us.end_date as subscription_expires_at, p.name as plan_name 
                                FROM users u 
                                JOIN user_subscriptions us ON u.id = us.user_id 
                                LEFT JOIN subscription_plans p ON us.plan_id = p.id
                                WHERE us.status = 'active' AND us.end_date > NOW() 
                                ORDER BY us.end_date DESC");
if ($sub_res) {
    while ($r = mysqli_fetch_assoc($sub_res)) {
        $admin_subscribers[] = $r;
    }
}

// Fetch all movies for quick management
$movies_res = mysqli_query($conn, "SELECT * FROM movies ORDER BY id DESC LIMIT 10");

// Fetch all series for quick management
$series_dashboard_res = mysqli_query($conn, "SELECT * FROM series ORDER BY id DESC LIMIT 10");
?>

<div class="mb-5">
    <h2 class="fw-bold text-light mb-4">⚙️ Admin Dashboard</h2>
    
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white p-3 shadow">
                <h4>Total Movies</h4>
                <h2><?php echo $total_movies; ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white p-3 shadow">
                <h4>Total Users</h4>
                <h2><?php echo $total_users; ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-warning text-dark p-3 shadow">
                <h4>Total Reviews</h4>
                <h2><?php echo $total_reviews; ?></h2>
            </div>
        </div>
    </div>
    
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card bg-info text-white p-3 shadow">
                <h4>Total Series</h4>
                <h2><?php echo $total_series; ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-secondary text-white p-3 shadow">
                <h4>Total Seasons</h4>
                <h2><?php echo $total_seasons; ?></h2>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-danger text-white p-3 shadow">
                <h4>Total Episodes</h4>
                <h2><?php echo $total_episodes; ?></h2>
            </div>
        </div>
    </div>
    
    <div class="card bg-dark border-secondary shadow mb-5">
        <div class="card-header border-secondary text-light fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-users text-warning me-2"></i> Active Subscribers</span>
        </div>
        <div class="card-body p-0">
            <?php if(count($admin_subscribers) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-dark table-hover mb-0 align-middle">
                        <thead class="table-active">
                            <tr>
                                <th class="ps-4 py-3 text-light fw-semibold">Subscriber Name</th>
                                <th class="py-3 text-light fw-semibold">Email Address</th>
                                <th class="py-3 text-light fw-semibold">Plan</th>
                                <th class="py-3 text-light fw-semibold">Valid Until</th>
                                <th class="pe-4 py-3 text-light fw-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($admin_subscribers as $sub): ?>
                            <tr>
                                <td class="ps-4 py-3 text-light fw-bold">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-secondary bg-opacity-50 text-light rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                            <?php echo strtoupper(substr($sub['username'] ?? 'U', 0, 1)); ?>
                                        </div>
                                        <?php echo htmlspecialchars($sub['username'] ?? 'Unknown'); ?>
                                    </div>
                                </td>
                                <td class="py-3 text-light opacity-75"><?php echo htmlspecialchars($sub['email']); ?></td>
                                <td class="py-3 text-light opacity-75"><?php echo htmlspecialchars($sub['plan_name'] ?? 'N/A'); ?></td>
                                <td class="py-3 text-warning fw-semibold"><?php echo date('M j, Y', strtotime($sub['subscription_expires_at'])); ?></td>
                                <td class="pe-4 py-3">
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">Active</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center p-5">
                    <i class="fas fa-user-slash fs-1 text-muted mb-3"></i>
                    <h5 class="text-light">No active subscribers found.</h5>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="card bg-dark border-secondary shadow mb-5">
        <div class="card-header border-secondary text-light fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-film text-info me-2"></i> Recent Movies</span>
            <a href="add_movie.php" class="btn btn-primary btn-sm">Add Movie</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-hover mb-0 align-middle">
                    <thead class="table-active">
                        <tr>
                            <th class="ps-4 py-3 text-light fw-semibold">Title</th>
                            <th class="py-3 text-light fw-semibold">Genre</th>
                            <th class="py-3 text-light fw-semibold">Year</th>
                            <th class="pe-4 py-3 text-light fw-semibold text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($m = mysqli_fetch_assoc($movies_res)): ?>
                        <tr>
                            <td class="ps-4 py-3 text-light fw-bold">
                                <?php echo htmlspecialchars($m['title']); ?>
                            </td>
                            <td class="py-3 text-light opacity-75"><?php echo htmlspecialchars($m['genre']); ?></td>
                            <td class="py-3 text-light opacity-75"><?php echo htmlspecialchars($m['release_year']); ?></td>
                            <td class="pe-4 py-3 text-end">
                                <a href="edit_movie.php?id=<?php echo $m['id']; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                                <a href="delete_movie.php?id=<?php echo $m['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this movie?')">Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <div class="card bg-dark border-secondary shadow mb-5">
        <div class="card-header border-secondary text-light fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-tv text-info me-2"></i> Recent Series</span>
            <a href="add_series.php" class="btn btn-primary btn-sm">Add Series</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-hover mb-0 align-middle">
                    <thead class="table-active">
                        <tr>
                            <th class="ps-4 py-3 text-light fw-semibold">Title</th>
                            <th class="py-3 text-light fw-semibold">Genre</th>
                            <th class="py-3 text-light fw-semibold">Year</th>
                            <th class="pe-4 py-3 text-light fw-semibold text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($s = mysqli_fetch_assoc($series_dashboard_res)): ?>
                        <tr>
                            <td class="ps-4 py-3 text-light fw-bold">
                                <?php echo htmlspecialchars($s['title']); ?>
                            </td>
                            <td class="py-3 text-light opacity-75"><?php echo htmlspecialchars($s['genre']); ?></td>
                            <td class="py-3 text-light opacity-75"><?php echo htmlspecialchars($s['release_year']); ?></td>
                            <td class="pe-4 py-3 text-end">
                                <a href="series_details.php?id=<?php echo $s['id']; ?>" class="btn btn-outline-info btn-sm">Manage</a>
                                <a href="edit_series.php?id=<?php echo $s['id']; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                                <a href="delete_series.php?id=<?php echo $s['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this series? All seasons and episodes will be deleted.')">Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

</div> <!-- Closes container from navbar.php -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
