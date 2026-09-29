<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin'){
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$chunk = isset($_FILES['chunk']) ? $_FILES['chunk'] : null;
$filename = isset($_POST['filename']) ? preg_replace("/[^a-zA-Z0-9.-]/", "_", $_POST['filename']) : '';
$chunkIndex = isset($_POST['chunkIndex']) ? (int)$_POST['chunkIndex'] : 0;
$totalChunks = isset($_POST['totalChunks']) ? (int)$_POST['totalChunks'] : 1;

if (!$chunk || $chunk['error'] !== UPLOAD_ERR_OK || empty($filename)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid chunk upload']);
    exit();
}

$upload_dir = __DIR__ . '/../uploads/videos';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Temporary file for appending chunks
$temp_path = $upload_dir . '/' . $filename . '.part';

$out = @fopen($temp_path, $chunkIndex == 0 ? "wb" : "ab");
if ($out) {
    $in = @fopen($chunk['tmp_name'], "rb");
    if ($in) {
        while ($buff = fread($in, 4096)) {
            fwrite($out, $buff);
        }
        fclose($in);
    } else {
        fclose($out);
        http_response_code(500);
        echo json_encode(['error' => 'Failed to open input stream']);
        exit();
    }
    fclose($out);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to open output stream']);
    exit();
}

// If this is the final chunk, rename the file to remove .part
if ($chunkIndex == $totalChunks - 1) {
    $final_path = $upload_dir . '/' . $filename;
    rename($temp_path, $final_path);
    echo json_encode(['status' => 'complete', 'file' => $filename]);
} else {
    echo json_encode(['status' => 'chunk_success']);
}
?>
