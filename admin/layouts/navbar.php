<?php
require_once __DIR__ . '/../../config/constants.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard | Movie House</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top border-bottom border-warning">
<div class="container">
<a class="navbar-brand fw-bold text-warning" href="<?php echo BASE_URL; ?>/admin/pages/index.php">
⚙️ Admin Panel
</a>
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
<span class="navbar-toggler-icon"></span>
</button>

<div class="collapse navbar-collapse" id="navbarNav">
<ul class="navbar-nav ms-auto align-items-center">
<li class="nav-item">
<a class="nav-link" href="<?php echo BASE_URL; ?>/admin/pages/index.php">Dashboard</a>
</li>
<li class="nav-item dropdown">
<a class="nav-link dropdown-toggle" href="#" id="moviesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">Movies</a>
<ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="moviesDropdown">
<li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/admin/pages/index.php">Manage Movies</a></li>
<li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/admin/pages/add_movie.php">Add Movie</a></li>
</ul>
</li>
<li class="nav-item dropdown">
<a class="nav-link dropdown-toggle" href="#" id="seriesDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">Series</a>
<ul class="dropdown-menu dropdown-menu-dark" aria-labelledby="seriesDropdown">
<li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/admin/pages/manage_series.php">Manage Series</a></li>
<li><a class="dropdown-item" href="<?php echo BASE_URL; ?>/admin/pages/add_series.php">Add Series</a></li>
</ul>
</li>
<li class="nav-item">
<a class="nav-link text-warning" href="<?php echo BASE_URL; ?>/admin/pages/subscriptions.php">Manage Subscriptions</a>
</li>
<li class="nav-item ms-lg-3">
<span class="navbar-text text-light fw-semibold me-3">
Admin: <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>
</span>
<a class="btn btn-outline-danger btn-sm" href="<?php echo BASE_URL; ?>/auth/logout.php">Logout</a>
</li>
</ul>
</div>
</div>
</nav>

<div class="container mt-4">
