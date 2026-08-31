<?php
$file = 'uploads/videos/1786869982_178643136602.ArraysCreation.mp4';
echo "mime_content_type: " . mime_content_type($file) . "\n";
$finfo = finfo_open(FILEINFO_MIME_TYPE);
echo "finfo: " . finfo_file($finfo, $file) . "\n";
finfo_close($finfo);
?>
