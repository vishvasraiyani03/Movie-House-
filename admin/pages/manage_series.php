<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

$series_res = mysqli_query($conn, "
    SELECT s.*, 
           (SELECT COUNT(*) FROM seasons WHERE series_id = s.id) as total_seasons,
           (SELECT COUNT(*) FROM episodes WHERE season_id IN (SELECT id FROM seasons WHERE series_id = s.id)) as total_episodes
    FROM series s 
    ORDER BY s.id DESC
");
?>

<div class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold text-light mb-0">📺 Manage Series</h2>
        <a href="add_series.php" class="btn btn-primary fw-bold px-4">+ Add New Series</a>
    </div>

    <div class="card bg-dark border-secondary shadow mb-5">
        <div class="card-header border-secondary text-light fw-bold d-flex justify-content-between align-items-center">
            <span><i class="fas fa-tv text-info me-2"></i> All TV Series</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-dark table-hover mb-0 align-middle">
                    <thead class="table-active">
                        <tr>
                            <th class="ps-4 py-3 text-light fw-semibold">Title</th>
                            <th class="py-3 text-light fw-semibold">Genre</th>
                            <th class="py-3 text-light fw-semibold">Year</th>
                            <th class="py-3 text-light fw-semibold text-center">Seasons</th>
                            <th class="py-3 text-light fw-semibold text-center">Episodes</th>
                            <th class="py-3 text-light fw-semibold">Status</th>
                            <th class="pe-4 py-3 text-light fw-semibold text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($s = mysqli_fetch_assoc($series_res)): ?>
                        <tr>
                            <td class="ps-4 py-3 text-light fw-bold">
                                <?php echo htmlspecialchars($s['title']); ?>
                            </td>
                            <td class="py-3 text-light opacity-75"><?php echo htmlspecialchars($s['genre']); ?></td>
                            <td class="py-3 text-light opacity-75"><?php echo htmlspecialchars($s['release_year']); ?></td>
                            <td class="py-3 text-light opacity-75 text-center"><?php echo $s['total_seasons']; ?></td>
                            <td class="py-3 text-light opacity-75 text-center"><?php echo $s['total_episodes']; ?></td>
                            <td class="py-3 text-light opacity-75">
                                <?php 
                                    $status_class = 'bg-success';
                                    if($s['status'] == 'Upcoming') $status_class = 'bg-warning text-dark';
                                    if($s['status'] == 'Completed') $status_class = 'bg-primary';
                                ?>
                                <span class="badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($s['status']); ?></span>
                            </td>
                            <td class="pe-4 py-3 text-end">
                                <a href="series_details.php?id=<?php echo $s['id']; ?>" class="btn btn-outline-info btn-sm">Manage</a>
                                <a href="edit_series.php?id=<?php echo $s['id']; ?>" class="btn btn-outline-warning btn-sm">Edit</a>
                                <a href="delete_series.php?id=<?php echo $s['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this series? All seasons and episodes will be deleted.')">Delete</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if(mysqli_num_rows($series_res) == 0): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No TV Series found. <a href="add_series.php">Add one now</a>.</td>
                        </tr>
                        <?php endif; ?>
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
