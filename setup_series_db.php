<?php
require_once __DIR__ . '/config/database.php';

echo "Setting up Series Database Tables...<br>";

// 1. Create Series Table
$sql_series = "CREATE TABLE IF NOT EXISTS `series` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `genre` varchar(100) NOT NULL,
  `industry` varchar(50) DEFAULT 'Hollywood',
  `release_year` int(4) NOT NULL,
  `description` text NOT NULL,
  `poster` varchar(255) DEFAULT NULL,
  `status` enum('Ongoing', 'Completed', 'Upcoming') DEFAULT 'Ongoing',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql_series)) {
    echo "Table 'series' created successfully.<br>";
} else {
    echo "Error creating table 'series': " . mysqli_error($conn) . "<br>";
}

// 2. Create Seasons Table
$sql_seasons = "CREATE TABLE IF NOT EXISTS `seasons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `series_id` int(11) NOT NULL,
  `season_number` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `release_year` int(4) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `poster` varchar(255) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`series_id`) REFERENCES `series`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_series_season` (`series_id`, `season_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql_seasons)) {
    echo "Table 'seasons' created successfully.<br>";
} else {
    echo "Error creating table 'seasons': " . mysqli_error($conn) . "<br>";
}

// 3. Create Episodes Table
$sql_episodes = "CREATE TABLE IF NOT EXISTS `episodes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `season_id` int(11) NOT NULL,
  `episode_number` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `release_date` date DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `video_file` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`season_id`) REFERENCES `seasons`(`id`) ON DELETE CASCADE,
  UNIQUE KEY `unique_season_episode` (`season_id`, `episode_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

if (mysqli_query($conn, $sql_episodes)) {
    echo "Table 'episodes' created successfully.<br>";
} else {
    echo "Error creating table 'episodes': " . mysqli_error($conn) . "<br>";
}

echo "Database setup complete.";
?>
