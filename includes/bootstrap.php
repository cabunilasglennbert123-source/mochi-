<?php
/* WHAT THIS FILE DOES: The core helpers used by every page: database connection, login/session, CSRF protection, and small utility functions. Read this file first. */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
date_default_timezone_set(APP_TZ);

/* ---------- small helpers ---------- */

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function app_path(): string {
    $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($d, '/') . '/';
}

function str_cut(string $s, int $len): string {
    return function_exists('mb_substr') ? mb_substr($s, 0, $len, 'UTF-8') : substr($s, 0, $len);
}

function now(): string { return date('Y-m-d H:i:s'); }

function json_out($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function redirect(string $to): void { header('Location: ' . $to); exit; }

/* ---------- database ---------- */

/* Every space has its own tables (s5_photos, ...) and its own upload folder. Space 0 = the first, original one. */
function space_id(): int {
    if (!isset($_SESSION) && !headers_sent()) start_session();
    return (int)($_SESSION['space'] ?? 0);
}
function space_sql(string $sql, int $n): string {
    if ($n === 0) return $sql;
    return (string)preg_replace('/\b(FROM|INTO|UPDATE|JOIN|TABLE(?: IF NOT EXISTS)?)(\s+`?)(users|settings|albums|photos|favorites|notes)\b/i', '${1}${2}s' . $n . '_${3}', $sql);
}
function upload_dir(): string { $n = space_id(); return UPLOAD_DIR . ($n ? '/s' . $n : ''); }

class SpacePDO extends PDO {
    #[\ReturnTypeWillChange]
    public function prepare($sql, $options = []) { return parent::prepare(space_sql($sql, space_id()), $options); }
    #[\ReturnTypeWillChange]
    public function query($sql, $mode = null, ...$args) { $s = space_sql($sql, space_id()); return $mode === null ? parent::query($s) : parent::query($s, $mode, ...$args); }
    #[\ReturnTypeWillChange]
    public function exec($sql) { return parent::exec(space_sql($sql, space_id())); }
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new SpacePDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => true,
    ]);
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/* ---------- settings ---------- */

function &settings_cache(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (db()->query('SELECT k, v FROM settings') as $r) $cache[$r['k']] = $r['v']; } catch (PDOException $e) {}
    }
    return $cache;
}

function setting(string $k, string $default = ''): string {
    $c = &settings_cache();
    return isset($c[$k]) && $c[$k] !== '' ? (string)$c[$k] : $default;
}

function set_setting(string $k, string $v): void {
    q('REPLACE INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
    $c = &settings_cache();
    $c[$k] = $v;
}

/* ---------- session, auth, csrf ---------- */

function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $life = SESSION_DAYS * 86400;
    $dir = DATA_DIR . '/sessions';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    if (is_dir($dir) && is_writable($dir)) session_save_path($dir);
    ini_set('session.gc_maxlifetime', (string)$life);
    session_cache_limiter(''); // we send our own Cache-Control (photos must be cacheable)
    session_name('lovevault_sid');
    session_set_cookie_params([
        'lifetime' => $life,
        'path' => app_path(),
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}

function check_csrf(): void {
    start_session();
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        if (strpos($_SERVER['SCRIPT_NAME'] ?? '', 'api.php') !== false) json_out(['error' => 'Session check failed. Reload the page and try again.'], 403);
        http_response_code(403);
        exit('Session check failed. Go back, reload the page and try again.');
    }
}

function installed(): bool { return true; } // login.php creates what it needs

function current_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    start_session();
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $row = q('SELECT id, username, display_name, emoji FROM users WHERE id = ?', [(int)$_SESSION['uid']])->fetch();
        if ($row) $u = $row;
    }
    return $u;
}

function require_login(bool $json = false): array {
    try {
        $u = current_user();
    } catch (Throwable $e) {
        if ($json) json_out(['error' => 'Server is not set up yet.'], 500);
        redirect('install.php');
    }
    if (!$u) {
        if ($json) json_out(['error' => 'Please log in again.', 'login' => true], 401);
        if (!installed()) redirect('install.php');
        redirect('login.php');
    }
    return $u;
}

function partner(): ?array {
    static $p = false;
    if ($p !== false) return $p;
    $me = current_user();
    $p = null;
    if ($me) {
        $row = q('SELECT id, username, display_name, emoji FROM users WHERE id <> ? ORDER BY id LIMIT 1', [(int)$me['id']])->fetch();
        if ($row) $p = $row;
    }
    return $p;
}

function user_name(int $id): string {
    static $names = null;
    if ($names === null) {
        $names = [];
        foreach (db()->query('SELECT id, display_name FROM users') as $r) $names[(int)$r['id']] = $r['display_name'];
    }
    return $names[$id] ?? 'Someone';
}

function login_throttled(): bool { return false; } // no lock-out

function note_failed_login(): void {
    sleep(2); // small pause after a wrong password
}

/* ---------- photos ---------- */

/** SQL fragment: a photo is visible unless it is a still-locked surprise from the partner. Needs :now and :me. */
function vis(string $a = 'p'): string {
    return "($a.unlock_at IS NULL OR $a.unlock_at <= :now OR $a.uploaded_by = :me)";
}

function base_params(): array {
    return [':now' => now(), ':me' => (int)current_user()['id']];
}

function fmt_photo(array $r): array {
    $locked = !empty($r['unlock_at']) && $r['unlock_at'] > now();
    return [
        'id' => (int)$r['id'],
        'caption' => $r['caption'],
        'place' => $r['place'],
        'tags' => $r['tags'],
        'taken' => $r['taken_at'],
        'w' => (int)$r['width'],
        'h' => (int)$r['height'],
        'album' => $r['album_id'] ? (int)$r['album_id'] : null,
        'by' => (int)$r['uploaded_by'],
        'fav' => (bool)($r['my_fav'] ?? 0),
        'favs' => (int)($r['fav_count'] ?? 0),
        'notes' => (int)($r['note_count'] ?? 0),
        'locked' => $locked,
        'unlock' => $r['unlock_at'] ?: null,
        'ext' => $r['ext'],
        'video' => strncmp((string)$r['mime'], 'video/', 6) === 0,
    ];
}

const PHOTO_SELECT = "SELECT p.*,
    EXISTS(SELECT 1 FROM favorites f WHERE f.photo_id = p.id AND f.user_id = :me) AS my_fav,
    (SELECT COUNT(*) FROM favorites f WHERE f.photo_id = p.id) AS fav_count,
    (SELECT COUNT(*) FROM notes n WHERE n.photo_id = p.id AND (n.unlock_at IS NULL OR n.unlock_at <= :now OR n.user_id = :me)) AS note_count
    FROM photos p";

/** Filters: album, fav, both, q, place, month, ids, offset, limit */
function fetch_photos(array $f): array {
    $where = [vis('p')];
    $params = base_params();
    if (!empty($f['album'])) { $where[] = 'p.album_id = :album'; $params[':album'] = (int)$f['album']; }
    if (!empty($f['fav'])) { $where[] = 'EXISTS(SELECT 1 FROM favorites f2 WHERE f2.photo_id = p.id AND f2.user_id = :me)'; }
    if (!empty($f['both'])) { $where[] = '(SELECT COUNT(*) FROM favorites f3 WHERE f3.photo_id = p.id) >= 2'; }
    if (!empty($f['place'])) { $where[] = 'p.place = :place'; $params[':place'] = (string)$f['place']; }
    if (!empty($f['month']) && preg_match('/^\d{4}-\d{2}$/', (string)$f['month'])) {
        $where[] = "DATE_FORMAT(p.taken_at, '%Y-%m') = :month"; $params[':month'] = $f['month'];
    }
    if (!empty($f['q'])) {
        $i = 0;
        foreach (preg_split('/\s+/', trim((string)$f['q'])) as $tok) {
            if ($tok === '') continue;
            $key = ':q' . $i++;
            $where[] = "CONCAT_WS(' ', p.caption, p.place, p.tags, p.orig_name, DATE_FORMAT(p.taken_at, '%Y %M %d')) LIKE $key";
            $params[$key] = '%' . addcslashes($tok, '%_\\') . '%';
            if ($i >= 6) break;
        }
    }
    if (!empty($f['ids']) && is_array($f['ids'])) {
        $ids = array_values(array_filter(array_map('intval', $f['ids'])));
        if (!$ids) return [];
        $where[] = 'p.id IN (' . implode(',', $ids) . ')';
    }
    $limit = max(1, min(600, (int)($f['limit'] ?? 80)));
    $offset = max(0, (int)($f['offset'] ?? 0));
    $order = !empty($f['order']) && $f['order'] === 'asc' ? 'ASC' : 'DESC';
    $sql = PHOTO_SELECT . ' WHERE ' . implode(' AND ', $where) . " ORDER BY p.taken_at $order, p.id $order LIMIT $limit OFFSET $offset";
    return array_map('fmt_photo', q($sql, $params)->fetchAll());
}

function count_photos(array $f = []): int {
    $where = [vis('p')];
    $params = base_params();
    if (!empty($f['album'])) { $where[] = 'p.album_id = :album'; $params[':album'] = (int)$f['album']; }
    return (int)q('SELECT COUNT(*) FROM photos p WHERE ' . implode(' AND ', $where), $params)->fetchColumn();
}

/* ---------- dates & milestones ---------- */

function together_info(): ?array {
    $a = setting('anniversary');
    if (!$a || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $a)) return null;
    $start = new DateTimeImmutable($a . ' 00:00:00');
    $today = new DateTimeImmutable('today');
    if ($start > $today) {
        return ['future' => true, 'days' => (int)$today->diff($start)->days, 'start' => $a];
    }
    $days = (int)$start->diff($today)->days;
    $diff = $start->diff($today);

    // next anniversary
    $next = $start->setDate((int)$today->format('Y'), (int)$start->format('m'), (int)$start->format('d'));
    if ($next < $today) $next = $next->modify('+1 year');
    $years = (int)$next->format('Y') - (int)$start->format('Y');
    $toNext = (int)$today->diff($next)->days;

    // next day milestone
    $marks = [100, 200, 300, 365, 400, 500, 600, 700, 730, 800, 900, 1000, 1095, 1200, 1500, 1825, 2000, 2500, 3000, 3650, 4000, 5000, 7300, 10000];
    $mark = null;
    foreach ($marks as $m) if ($m > $days) { $mark = $m; break; }
    $markInfo = null;
    if ($mark) {
        $d = $start->modify('+' . $mark . ' days');
        $markInfo = ['days' => $mark, 'date' => $d->format('Y-m-d'), 'in' => $mark - $days];
    }
    return [
        'future' => false,
        'start' => $a,
        'days' => $days,
        'y' => (int)$diff->y, 'm' => (int)$diff->m, 'd' => (int)$diff->d,
        'next_years' => $years,
        'next_date' => $next->format('Y-m-d'),
        'next_in' => $toNext,
        'milestone' => $markInfo,
    ];
}

/** "in 3 days", "in 5 hours", "in 12 minutes" for a future datetime. */
function until_text(string $dt): string {
    $s = strtotime($dt) - time();
    if ($s <= 0) return 'now';
    if ($s < 3600) return 'in ' . plural(max(1, (int)round($s / 60)), 'minute');
    if ($s < 86400) return 'in ' . plural((int)round($s / 3600), 'hour');
    $d = (int)ceil($s / 86400);
    return $d === 1 ? 'tomorrow' : 'in ' . $d . ' days';
}

function rel_days(int $n): string {
    if ($n <= 0) return 'today';
    return $n === 1 ? 'tomorrow' : 'in ' . $n . ' days';
}

function plural(int $n, string $one, ?string $many = null): string {
    return $n . ' ' . ($n === 1 ? $one : ($many ?? $one . 's'));
}