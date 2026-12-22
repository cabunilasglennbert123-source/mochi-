<?php
/* WHAT THIS FILE DOES: Serves one photo or video file to a logged-in person (and hides surprises until their time). */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$me = require_login(true);
$id = (int)($_GET['id'] ?? 0);
$size = (string)($_GET['s'] ?? 'medium');
$download = !empty($_GET['dl']);

$row = q('SELECT * FROM photos p WHERE p.id = :id AND ' . vis('p'), [':id' => $id] + base_params())->fetch();
if (!$row) { http_response_code(404); exit('Not found'); }

$orig = upload_dir() . '/original/' . $row['file'] . '.' . $row['ext'];
$thumb = upload_dir() . '/thumb/' . $row['file'] . '.jpg';
$medium = upload_dir() . '/medium/' . $row['file'] . '.jpg';

if ($download || $size === 'full') { $path = $orig; $mime = $row['mime']; }
elseif ($size === 'thumb') { $path = is_file($thumb) ? $thumb : $orig; $mime = is_file($thumb) ? 'image/jpeg' : $row['mime']; }
else { $path = is_file($medium) ? $medium : $orig; $mime = is_file($medium) ? 'image/jpeg' : $row['mime']; }

if (!is_file($path)) { http_response_code(404); exit('File missing'); }

$etag = '"' . md5($path . filemtime($path) . filesize($path)) . '"';
header('ETag: ' . $etag);
header('Cache-Control: private, max-age=31536000, immutable');
header('X-Content-Type-Options: nosniff');
if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) { http_response_code(304); exit; }

$total = (int)filesize($path);
$isVideo = strncmp($mime, 'video/', 6) === 0;
$start = 0; $end = $total - 1; $status = 200;
header('Accept-Ranges: bytes');
if ($isVideo && !empty($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/', trim($_SERVER['HTTP_RANGE']), $m) && ($m[1] !== '' || $m[2] !== '')) {
    if ($m[1] === '') { $start = max(0, $total - (int)$m[2]); }
    else { $start = (int)$m[1]; if ($m[2] !== '') $end = min($end, (int)$m[2]); }
    if ($start > $end || $start >= $total) {
        http_response_code(416);
        header('Content-Range: bytes */' . $total);
        exit;
    }
    $status = 206;
    header('Content-Range: bytes ' . $start . '-' . $end . '/' . $total);
}
http_response_code($status);
header('Content-Type: ' . $mime);
header('Content-Length: ' . ($end - $start + 1));
if ($download) {
    $name = preg_replace('/[^\w.\- ]+/u', '_', $row['orig_name'] ?: ('photo-' . $id . '.' . $row['ext']));
    header('Content-Disposition: attachment; filename="' . $name . '"');
}
session_write_close();
@set_time_limit(0);
while (ob_get_level() > 0) @ob_end_clean();
$fh = fopen($path, 'rb');
if ($fh === false) exit;
fseek($fh, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($fh) && !connection_aborted()) {
    $chunk = fread($fh, (int)min(1048576, $left));
    if ($chunk === false || $chunk === '') break;
    echo $chunk;
    $left -= strlen($chunk);
    flush();
}
fclose($fh);