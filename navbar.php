<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Movie House | Premium Streaming</title>

<!-- Bootstrap CSS -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<!-- Custom Premium CSS -->
<link href="assets/css/style.css" rel="stylesheet">

</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
<div class="container">
<a class="navbar-brand fw-bold" href="index.php">
🎬 Movie House
</a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
<span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="navbarNav">
<ul class="navbar-nav ms-auto align-items-center">
<li class="nav-item">
<a class="nav-link" href="index.php">Browse</a>
</li>
<?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
<li class="nav-item">
<a class="nav-link" href="add_movie2.php">Add Movie</a>
</li>
<li class="nav-item">
<a class="nav-link text-warning" href="admin_subscriptions.php">Add Subscriptions</a>
</li>
<?php else: ?>
<li class="nav-item">
<a class="nav-link text-accent" href="subscribe.php" style="color: var(--accent-color);">My Subscription</a>
</li>
<?php endif; ?>
<li class="nav-item ms-lg-3">
<span class="navbar-text text-light fw-semibold me-3">
Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>
</span>
<a class="btn btn-outline-danger btn-sm" href="logout.php">Logout</a>
</li>
</ul>
</div>
</div>
</nav>

<div class="container mt-4">