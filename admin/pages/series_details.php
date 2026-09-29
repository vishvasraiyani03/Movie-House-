<?php
require_once __DIR__ . '/../../middleware/admin_auth.php';
require_once __DIR__ . '/../../config/database.php';
include __DIR__ . '/../layouts/navbar.php';

if(!isset($_GET['id'])) {
    header("Location: manage_series.php");
    exit();
}

$series_id = intval($_GET['id']);

// Fetch Series Info
$series_query = mysqli_query($conn, "SELECT * FROM series WHERE id = $series_id");
if(mysqli_num_rows($series_query) == 0) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>Series not found.</div></div>";
    include __DIR__ . '/../layouts/footer.php';
    exit();
}
$series = mysqli_fetch_assoc($series_query);

// Fetch Seasons and their Episodes
$seasons_query = mysqli_query($conn, "SELECT * FROM seasons WHERE series_id = $series_id ORDER BY season_number ASC");
$seasons = [];
$total_episodes = 0;
while($season = mysqli_fetch_assoc($seasons_query)) {
    $season_id = $season['id'];
    $episodes_query = mysqli_query($conn, "SELECT * FROM episodes WHERE season_id = $season_id ORDER BY episode_number ASC");
    $episodes = [];
    while($episode = mysqli_fetch_assoc($episodes_query)) {
        $episodes[] = $episode;
        $total_episodes++;
    }
    $season['episodes'] = $episodes;
    $seasons[] = $season;
}
$total_seasons = count($seasons);
?>

<div class="row mb-4">
    <div class="col-md-3">
        <?php if(!empty($series['poster'])): ?>
            <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $series['poster']; ?>" alt="Poster" class="img-fluid rounded shadow w-100">
        <?php else: ?>
            <div class="bg-secondary text-center d-flex align-items-center justify-content-center rounded shadow" style="height: 350px;">
                <span class="text-light">No Poster</span>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-md-9">
        <h1 class="fw-bold text-light text-uppercase mb-2"><?php echo htmlspecialchars($series['title']); ?></h1>
        <p class="text-warning fw-bold mb-3">
            Genre: <span class="text-light fw-normal"><?php echo htmlspecialchars($series['genre']); ?></span> | 
            Release Year: <span class="text-light fw-normal"><?php echo htmlspecialchars($series['release_year']); ?></span> | 
            Status: <span class="text-light fw-normal"><?php echo htmlspecialchars($series['status']); ?></span>
        </p>
        <div class="d-flex gap-3 mb-3">
            <span class="badge bg-secondary">Seasons: <?php echo $total_seasons; ?></span>
            <span class="badge bg-secondary">Episodes: <?php echo $total_episodes; ?></span>
        </div>
        <p class="text-light opacity-75 mb-4" style="line-height: 1.6;">
            <?php echo nl2br(htmlspecialchars($series['description'])); ?>
        </p>
        <div class="d-flex gap-2">
            <a href="edit_series.php?id=<?php echo $series_id; ?>" class="btn btn-warning"><i class="fas fa-edit"></i> Edit Series</a>
            <a href="delete_series.php?id=<?php echo $series_id; ?>" class="btn btn-danger" onclick="return confirm('Delete this series completely?');"><i class="fas fa-trash"></i> Delete Series</a>
            <a href="add_season.php?series_id=<?php echo $series_id; ?>" class="btn btn-primary"><i class="fas fa-plus"></i> Add Season</a>
        </div>
    </div>
</div>

<hr class="border-secondary mb-4">

<h3 class="text-light fw-bold mb-4">Seasons & Episodes</h3>

<div class="accordion accordion-flush" id="seasonsAccordion">
    <?php if($total_seasons == 0): ?>
        <div class="alert alert-dark text-center">No seasons found for this series. <a href="add_season.php?series_id=<?php echo $series_id; ?>">Add one now</a>.</div>
    <?php endif; ?>

    <?php foreach($seasons as $index => $season): ?>
    <div class="accordion-item bg-dark border border-secondary mb-3 rounded">
        <h2 class="accordion-header" id="heading<?php echo $season['id']; ?>">
            <button class="accordion-button bg-dark text-light collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapse<?php echo $season['id']; ?>" aria-expanded="false" aria-controls="collapse<?php echo $season['id']; ?>">
                <span class="fw-bold fs-5">Season <?php echo $season['season_number']; ?> <?php echo !empty($season['title']) ? ' - ' . htmlspecialchars($season['title']) : ''; ?></span>
                <span class="badge bg-info text-dark ms-3"><?php echo count($season['episodes']); ?> Episodes</span>
            </button>
        </h2>
        <div id="collapse<?php echo $season['id']; ?>" class="accordion-collapse collapse" aria-labelledby="heading<?php echo $season['id']; ?>" data-bs-parent="#seasonsAccordion">
            <div class="accordion-body bg-dark text-light border-top border-secondary p-4">
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <p class="mb-0 text-muted">
                        <?php echo !empty($season['release_year']) ? 'Released: ' . $season['release_year'] : ''; ?>
                    </p>
                    <div class="btn-group">
                        <a href="add_episode.php?season_id=<?php echo $season['id']; ?>" class="btn btn-sm btn-success">+ Add Episode</a>
                        <a href="edit_season.php?id=<?php echo $season['id']; ?>" class="btn btn-sm btn-outline-warning">Edit Season</a>
                        <a href="delete_season.php?id=<?php echo $season['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete this season and all its episodes?');">Delete</a>
                    </div>
                </div>

                <?php if(!empty($season['description'])): ?>
                    <p class="small text-light opacity-75 mb-4"><?php echo nl2br(htmlspecialchars($season['description'])); ?></p>
                <?php endif; ?>

                <?php if(count($season['episodes']) > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-dark table-hover mb-0">
                            <thead>
                                <tr>
                                    <th width="5%">Ep</th>
                                    <th width="30%">Title</th>
                                    <th width="15%">Duration</th>
                                    <th width="15%">Release Date</th>
                                    <th width="15%">Status</th>
                                    <th width="20%" class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="align-middle">
                                <?php foreach($season['episodes'] as $ep): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo $ep['episode_number']; ?></td>
                                    <td>
                                        <?php if(!empty($ep['thumbnail'])): ?>
                                            <img src="<?php echo BASE_URL; ?>/uploads/<?php echo $ep['thumbnail']; ?>" width="40" height="40" class="rounded me-2" style="object-fit: cover;">
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($ep['title']); ?>
                                    </td>
                                    <td class="text-muted small"><?php echo htmlspecialchars($ep['duration']); ?></td>
                                    <td class="text-muted small"><?php echo htmlspecialchars($ep['release_date']); ?></td>
                                    <td>
                                        <?php if($ep['status'] == 'Available'): ?>
                                            <span class="badge bg-success">Available</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary"><?php echo htmlspecialchars($ep['status'] ?? 'Draft'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="edit_episode.php?id=<?php echo $ep['id']; ?>" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit"></i></a>
                                        <a href="delete_episode.php?id=<?php echo $ep['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete episode?');"><i class="fas fa-trash"></i></a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center text-muted py-3">No episodes added yet.</div>
                <?php endif; ?>

            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<style>
/* To prevent accordion button background color change on click */
.accordion-button:not(.collapsed) {
    background-color: #212529 !important;
    color: #f8f9fa !important;
    box-shadow: inset 0 -1px 0 rgba(0,0,0,.125);
}
.accordion-button::after {
    filter: invert(1);
}
</style>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
