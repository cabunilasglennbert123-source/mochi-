<?php
/* WHAT THIS FILE DOES: Builds a downloadable zip of all photos, videos and a database file. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';

$me = require_login();
start_session();
$tok = (string)($_GET['t'] ?? '');
if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $tok)) { http_response_code(403); exit('Open Settings and use the Download backup button.'); }
if (!class_exists('ZipArchive')) { http_response_code(500); exit('The PHP zip extension is not enabled on this server.'); }

@set_time_limit(0);
@ini_set('memory_limit', '512M');
session_write_close();

function sql_dump(): string {
    $pdo = db();
    $out = "-- Mochi backup " . date('Y-m-d H:i:s') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    $out .= file_get_contents(__DIR__ . '/includes/schema.sql') . "\n";
    foreach (['users', 'settings', 'albums', 'photos', 'favorites', 'notes'] as $t) {
        $rows = $pdo->query("SELECT * FROM `$t`")->fetchAll();
        foreach ($rows as $r) {
            $cols = '`' . implode('`,`', array_keys($r)) . '`';
            $vals = implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v), array_values($r)));
            $out .= "INSERT INTO `$t` ($cols) VALUES ($vals);\n";
        }
        $out .= "\n";
    }
    return $out;
}

$lite = !empty($_GET['lite']);   // lite = leave the original videos out (covers are kept)
$skip = [];
if ($lite) {
    foreach (q("SELECT file, ext FROM photos WHERE mime LIKE 'video/%'")->fetchAll() as $v) $skip['original/' . $v['file'] . '.' . $v['ext']] = true;
}
$need = 0;
foreach (['original', 'medium', 'thumb'] as $d) {
    foreach (glob(upload_dir() . '/' . $d . '/*') ?: [] as $p) { if (is_file($p) && empty($skip[$d . '/' . basename($p)])) $need += (int)filesize($p); }
}
$free = @disk_free_space(sys_get_temp_dir());
if ($free !== false && $need * 1.05 > $free) {
    http_response_code(507);
    exit('Not enough free disk space for the full backup (' . round($need / 1048576) . ' MB needed). Go back to Settings and use "Backup without videos", or free some space.');
}
$tmp = tempnam(sys_get_temp_dir(), 'lvbk');
$zip = new ZipArchive();
if ($zip->open($tmp, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) { http_response_code(500); exit('Could not create the backup file.'); }

$zip->addFromString('database.sql', sql_dump());
$zip->addFromString('RESTORE.txt',
"How to restore this backup\n"
. "1. Install Mochi on the new server (README.md) but stop before running install.php.\n"
. "2. Create an empty database and import database.sql with phpMyAdmin.\n"
. "3. Copy the folders original/, medium/ and thumb/ from this zip into the uploads/ folder of the app.\n"
. "4. Open the app and log in with your old usernames and passwords.\n"
. ($lite ? "\nNote: this was a backup WITHOUT the original videos. Videos will show their cover picture but will not play until you copy the video files back into uploads/original/.\n" : ""));

foreach (['original', 'medium', 'thumb'] as $d) {
    $dir = upload_dir() . '/' . $d;
    if (!is_dir($dir)) continue;
    foreach (scandir($dir) ?: [] as $f) {
        if ($f[0] === '.') continue;
        $p = $dir . '/' . $f;
        if (is_file($p) && empty($skip[$d . '/' . $f])) {
            $zip->addFile($p, "uploads/$d/$f");
            if (method_exists($zip, 'setCompressionName')) $zip->setCompressionName("uploads/$d/$f", ZipArchive::CM_STORE);
        }
    }
}
$zip->close();

$name = 'lovevault-backup-' . date('Y-m-d') . ($lite ? '-no-videos' : '') . '.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize($tmp));
header('Cache-Control: no-store');
readfile($tmp);
@unlink($tmp);