<?php
/* WHAT THIS FILE DOES: Makes the app installable on a phone ("Add to Home Screen"). */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';

$name = 'Mochi'; // the app name shown on the phone

header('Content-Type: application/manifest+json; charset=utf-8');
header('Cache-Control: public, max-age=3600');
echo json_encode([
    'name' => $name,
    'short_name' => str_cut($name, 12),
    'description' => 'Our private photo home.',
    'id' => './',
    'start_url' => 'home.php',
    'scope' => './',
    'display' => 'standalone',
    'orientation' => 'portrait-primary',
    'background_color' => '#190f16',
    'theme_color' => '#190f16',
    'icons' => [
        ['src' => 'assets/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => 'assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
        ['src' => 'assets/img/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
    ],
    'shortcuts' => [
        ['name' => 'Add photos', 'url' => 'upload.php', 'icons' => [['src' => 'assets/img/icon-192.png', 'sizes' => '192x192']]],
        ['name' => 'Photos', 'url' => 'gallery.php', 'icons' => [['src' => 'assets/img/icon-192.png', 'sizes' => '192x192']]],
        ['name' => 'Love notes', 'url' => 'notes.php', 'icons' => [['src' => 'assets/img/icon-192.png', 'sizes' => '192x192']]],
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
