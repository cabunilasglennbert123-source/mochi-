<?php
/* WHAT THIS FILE DOES: The shared page frame for logged-in pages: header, bottom menu, icons, CSS/JS links. */
declare(strict_types=1);

function icon(string $name, string $class = ''): string {
    return '<svg class="ic ' . h($class) . '" aria-hidden="true"><use href="#i-' . h($name) . '"/></svg>';
}

function sprite(): string {
    return <<<'SVG'
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
<symbol id="i-heart" viewBox="0 0 24 24"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></symbol>
<symbol id="i-home" viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></symbol>
<symbol id="i-photos" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></symbol>
<symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
<symbol id="i-folder" viewBox="0 0 24 24"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></symbol>
<symbol id="i-mail" viewBox="0 0 24 24"><path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="M22 6l-10 7L2 6"/></symbol>
<symbol id="i-pin" viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></symbol>
<symbol id="i-play" viewBox="0 0 24 24"><path d="M5 3l14 9-14 9z"/></symbol>
<symbol id="i-pause" viewBox="0 0 24 24"><path d="M6 4h4v16H6zM14 4h4v16h-4z"/></symbol>
<symbol id="i-sliders" viewBox="0 0 24 24"><path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6"/></symbol>
<symbol id="i-logout" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></symbol>
<symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></symbol>
<symbol id="i-download" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/></symbol>
<symbol id="i-trash" viewBox="0 0 24 24"><path d="M3 6h18M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></symbol>
<symbol id="i-edit" viewBox="0 0 24 24"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></symbol>
<symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6L6 18M6 6l12 12"/></symbol>
<symbol id="i-left" viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></symbol>
<symbol id="i-right" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></symbol>
<symbol id="i-check" viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></symbol>
<symbol id="i-camera" viewBox="0 0 24 24"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/></symbol>
<symbol id="i-lock" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></symbol>
<symbol id="i-menu" viewBox="0 0 24 24"><path d="M3 12h18M3 6h18M3 18h18"/></symbol>
<symbol id="i-moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></symbol>
<symbol id="i-gift" viewBox="0 0 24 24"><path d="M20 12v10H4V12M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></symbol>
<symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></symbol>
<symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></symbol>
<symbol id="i-music" viewBox="0 0 24 24"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></symbol>
<symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></symbol>
<symbol id="i-select" viewBox="0 0 24 24"><path d="M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></symbol>
<symbol id="i-shuffle" viewBox="0 0 24 24"><path d="M16 3h5v5M4 20L21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/></symbol>
<symbol id="i-expand" viewBox="0 0 24 24"><path d="M8 3H5a2 2 0 0 0-2 2v3M21 8V5a2 2 0 0 0-2-2h-3M3 16v3a2 2 0 0 0 2 2h3M16 21h3a2 2 0 0 0 2-2v-3"/></symbol>
<symbol id="i-offline" viewBox="0 0 24 24"><path d="M1 1l22 22M16.7 11.1A11 11 0 0 1 22.6 9M5 12.6a11 11 0 0 1 5.2-2.7M8.5 16.4a6 6 0 0 1 7 0M12 20h.01"/></symbol>
<symbol id="i-comment" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></symbol>
<symbol id="i-send" viewBox="0 0 24 24"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4z"/></symbol>
</defs></svg>
SVG;
}

function page_head(string $title, string $active = 'home', array $opts = []): void {
    $GLOBALS['lv_active'] = $active;
    $me = current_user();
    $partner = partner();
    $coupleTitle = setting('couple_title', 'Our Story');
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: private, no-cache');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    $v = APP_VERSION . '.cozy5';
    $bodyClass = $opts['body'] ?? '';
    $cfg = [
        'csrf' => csrf_token(),
        'me' => ['id' => (int)$me['id'], 'name' => $me['display_name'], 'emoji' => $me['emoji']],
        'partner' => $partner ? ['id' => (int)$partner['id'], 'name' => $partner['display_name'], 'emoji' => $partner['emoji']] : null,
        'maxUpload' => max_upload_bytes_safe(),
        'version' => $v,
        'title' => $coupleTitle,
    ];
    ?>
<!doctype html>
<html lang="en" data-theme="soft">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#fdeaf0">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="<?= h($coupleTitle) ?>">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<title><?= h($title) ?> · <?= h($coupleTitle) ?></title>
<link rel="manifest" href="manifest.php">
<link rel="icon" href="assets/img/favicon-32.png" sizes="32x32">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
<script>
(function(){try{var d=document.documentElement,t=localStorage.getItem('lv-theme'),h=parseInt(localStorage.getItem('lv-hue'),10);
if(t!=='safelight')t='soft';if(!(h>=0&&h<=360))h=340;d.dataset.theme=t;d.style.setProperty('--h',h);
function x(h,s,l){s/=100;l/=100;var a=s*Math.min(l,1-l),f=function(n){var k=(n+h/30)%12,c=l-a*Math.max(Math.min(k-3,9-k,1),-1);return Math.round(255*c).toString(16).padStart(2,'0')};return '#'+f(0)+f(8)+f(4)}
var m=document.querySelector('meta[name=theme-color]');if(m)m.content=t==='safelight'?x(h,30,9):x(h,78,94);}catch(e){}})();
</script>
<link rel="stylesheet" href="assets/css/app.css?v=<?= h($v) ?>">
<?php foreach (($opts['css'] ?? []) as $css): ?><link rel="stylesheet" href="assets/css/<?= h($css) ?>?v=<?= h($v) ?>">
<?php endforeach; ?>
</head>
<body class="<?= h($bodyClass) ?>" data-page="<?= h($active) ?>">
<?= sprite() ?>
<script>window.LV = <?= json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?>;</script>
<?php if (empty($opts['bare'])): ?>
<div class="shell">
  <aside class="side" aria-label="Main">
    <a class="brand" href="home.php">
      <span class="brand-mark"><?= icon('heart', 'filled') ?></span>
      <span class="brand-name"><?= h($coupleTitle) ?></span>
    </a>
    <nav class="side-nav">
      <?= nav_link('home.php', 'home', 'Home', $active) ?>
      <?= nav_link('gallery.php', 'photos', 'Photos', $active) ?>
      <?= nav_link('albums.php', 'folder', 'Albums', $active) ?>
      <?= nav_link('places.php', 'pin', 'Places', $active) ?>
      <?= nav_link('notes.php', 'mail', 'Love notes', $active) ?>
      <?= nav_link('slideshow.php', 'play', 'Slideshow', $active) ?>
      <?= nav_link('settings.php', 'sliders', 'Settings', $active) ?>
    </nav>
    <a class="btn btn-primary side-upload" href="upload.php"><?= icon('plus') ?> Add photos</a>
    <div class="side-foot">
      <span class="who"><?= h($me['emoji']) ?> <?= h($me['display_name']) ?></span>
      <a href="logout.php" class="link-quiet"><?= icon('logout') ?> Log out</a>
    </div>
  </aside>

  <div class="main">
    <header class="top">
      <a class="brand brand-sm" href="home.php"><span class="brand-mark"><?= icon('heart', 'filled') ?></span><span class="brand-name"><?= h($coupleTitle) ?></span></a>
      <div class="top-actions">
        <span class="net-pill" id="netPill" hidden><?= icon('offline') ?> <span id="netText">Offline</span></span>
        <a class="icon-btn" href="gallery.php?focus=search" aria-label="Search photos"><?= icon('search') ?></a>
        <button class="icon-btn" id="moreBtn" aria-label="More"><?= icon('menu') ?></button>
      </div>
    </header>
    <main id="content" class="content">
<?php else: ?>
<main class="bare">
<?php endif;
}

function nav_link(string $href, string $icon, string $label, string $active): string {
    $key = pathinfo($href, PATHINFO_FILENAME);
    $map = ['home' => 'home', 'gallery' => 'photos', 'albums' => 'albums', 'places' => 'places', 'notes' => 'notes', 'slideshow' => 'slideshow', 'settings' => 'settings'];
    $is = ($map[$key] ?? $key) === $active;
    return '<a href="' . h($href) . '" class="nav-item' . ($is ? ' on' : '') . '"' . ($is ? ' aria-current="page"' : '') . '>' . icon($icon) . '<span>' . h($label) . '</span></a>';
}

function page_foot(array $scripts = [], array $opts = []): void {
    $v = APP_VERSION . '.cozy5';
    $active = $GLOBALS['lv_active'] ?? '';
    if (empty($opts['bare'])): ?>
    </main>
  </div>

  <nav class="tabbar" aria-label="Main">
    <?= tab_link('home.php', 'home', 'Home', 'home', $active) ?>
    <?= tab_link('gallery.php', 'photos', 'Photos', 'photos', $active) ?>
    <a class="tab-add" href="upload.php" aria-label="Add photos"><?= icon('plus') ?></a>
    <?= tab_link('albums.php', 'folder', 'Albums', 'albums', $active) ?>
    <?= tab_link('notes.php', 'mail', 'Notes', 'notes', $active) ?>
  </nav>
</div>

<div class="sheet-back" id="moreBack" hidden></div>
<div class="more-sheet" id="moreSheet" hidden role="dialog" aria-label="More">
  <a href="places.php"><?= icon('pin') ?> Places</a>
  <a href="slideshow.php"><?= icon('play') ?> Slideshow</a>
  <a href="settings.php"><?= icon('sliders') ?> Settings</a>
  <button type="button" id="themeBtn"><?= icon('moon') ?> Switch look</button>
  <a href="logout.php"><?= icon('logout') ?> Log out</a>
</div>
<?php else: ?>
</main>
<?php endif; ?>
<div class="toasts" id="toasts" aria-live="polite"></div>
<script src="assets/js/app.js?v=<?= h($v) ?>"></script>
<?php foreach ($scripts as $s): ?><script src="assets/js/<?= h($s) ?>?v=<?= h($v) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

function tab_link(string $href, string $icon, string $label, string $key, string $active): string {
    $on = $key === $active;
    return '<a href="' . h($href) . '" class="tab' . ($on ? ' on' : '') . '">' . icon($icon) . '<span>' . h($label) . '</span></a>';
}

function max_upload_bytes_safe(): int {
    if (!function_exists('max_upload_bytes')) require_once __DIR__ . '/images.php';
    return max_upload_bytes();
}
