<?php
$ch = curl_init('http://localhost/movie_house/stream_video.php?id=15');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
$response = curl_exec($ch);
$header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$header = substr($response, 0, $header_size);
$body = substr($response, $header_size);
echo "HEADERS:\n$header\n";
echo "BODY PREVIEW (first 50 bytes):\n" . bin2hex(substr($body, 0, 50)) . "\n";
?>
