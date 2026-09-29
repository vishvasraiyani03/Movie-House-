<?php
error_reporting(0);
require_once __DIR__ . '/../../middleware/user_auth.php';
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit("Forbidden: You must be logged in to stream this video.");
}
if (!isset($_SESSION['is_subscribed']) || $_SESSION['is_subscribed'] != 1) {
    require_once __DIR__ . '/../../services/subscription_helper.php';
    $active_sub = getUserActiveSubscription($conn, $_SESSION['user_id']);
    if ($active_sub) {
        $_SESSION['is_subscribed'] = 1;
    } else {
        http_response_code(403);
        exit("Forbidden: You need an active subscription to stream this video.");
    }
}
if (!isset($_GET['id'])) {
    http_response_code(400);
    exit("Bad Request: Missing episode ID.");
}

$id = intval($_GET['id']);
$result = mysqli_query($conn, "SELECT video_file FROM episodes WHERE id='$id'");

if (mysqli_num_rows($result) == 0) {
    http_response_code(404);
    exit("Not Found: Episode does not exist.");
}

$episode = mysqli_fetch_assoc($result);
if (empty($episode['video_file'])) {
    http_response_code(404);
    exit("Not Found: No video file associated with this episode.");
}

$file = __DIR__ . '/../../uploads/videos/' . $episode['video_file'];

if (!file_exists($file)) {
    http_response_code(404);
    exit("Not Found: Video file is missing on the server.");
}

// Close session to prevent locking the browser during video streaming
session_write_close();

// Clear output buffer to prevent memory exhaustion and corrupt data
while (ob_get_level() > 0) {
    ob_end_clean();
}

$fp = @fopen($file, 'rb');
if (!$fp) {
    http_response_code(500);
    exit("Internal Server Error: Unable to open video file.");
}

$size = filesize($file);
$length = $size;
$start = 0;
$end = $size - 1;

// Get mime type based on extension
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$mime_type = "video/mp4";
if ($ext === 'webm') $mime_type = "video/webm";
else if ($ext === 'ogg') $mime_type = "video/ogg";
else if ($ext === 'mkv') $mime_type = "video/x-matroska";

header("Content-Type: $mime_type");
header("Accept-Ranges: bytes");

if (isset($_SERVER['HTTP_RANGE'])) {
    $c_start = $start;
    $c_end = $end;
    list(, $range) = explode('=', $_SERVER['HTTP_RANGE'], 2);
    
    if (strpos($range, ',') !== false) {
        header('HTTP/1.1 416 Requested Range Not Satisfiable');
        header("Content-Range: bytes $start-$end/$size");
        exit;
    }
    
    if ($range == '-') {
        $c_start = $size - substr($range, 1);
    } else {
        $range_arr = explode('-', $range);
        $c_start = $range_arr[0];
        $c_end = (isset($range_arr[1]) && is_numeric($range_arr[1])) ? $range_arr[1] : $size;
    }
    
    $c_end = ($c_end > $end) ? $end : $c_end;
    
    if ($c_start > $c_end || $c_start > $size - 1 || $c_end >= $size) {
        header('HTTP/1.1 416 Requested Range Not Satisfiable');
        header("Content-Range: bytes $start-$end/$size");
        exit;
    }
    
    $start = $c_start;
    $end = $c_end;
    $length = $end - $start + 1;
    fseek($fp, $start);
    header('HTTP/1.1 206 Partial Content');
    header("Content-Range: bytes $start-$end/$size");
}

header("Content-Length: " . $length);

$buffer = 1024 * 8;
while (!feof($fp) && ($p = ftell($fp)) <= $end) {
    if ($p + $buffer > $end) {
        $buffer = $end - $p + 1;
    }
    set_time_limit(0); // Reset time limit for large files
    echo fread($fp, $buffer);
    flush();
}

fclose($fp);
?>
