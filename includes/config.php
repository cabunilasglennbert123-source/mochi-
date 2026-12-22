<?php
/* WHAT THIS FILE DOES: Settings: database details, timezone, how long you stay logged in. */
/**
 * Mochi configuration.
 * Defaults work with a fresh XAMPP install (user "root", empty password).
 * On online hosting, put the database details from your hosting panel here.
 */
// Database details. Do NOT put real passwords in this file.
// On online hosting, copy includes/config.local.example.php to
// includes/config.local.php and put your real database details there.
// If config.local.php exists it is used; otherwise the XAMPP defaults below apply.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', 'lovevault');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// Your timezone: https://www.php.net/manual/en/timezones.php
define('APP_TZ', 'Asia/Manila');

// How long you stay logged in on a device (days).
define('SESSION_DAYS', 90);

// Bump this after changing CSS/JS so phones fetch the new files.
define('APP_VERSION', '1.0.2');

define('ROOT_DIR', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_DIR . '/uploads');
define('DATA_DIR', ROOT_DIR . '/data');