<?php
/* WHAT THIS FILE DOES: The shared page frame for pages shown before login (login page, invite page). */
declare(strict_types=1);
/* Head/foot for pages that are shown before login (login, install). */

function public_head(string $title, string $title2 = 'Our Story'): void {
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    $v = APP_VERSION . '.cozy5';
    ?>
<!doctype html>
<html lang="en" data-theme="soft">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex,nofollow">
<meta name="theme-color" content="#fdeaf0">
<title><?= h($title) ?> · <?= h($title2) ?></title>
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
</head>
<body class="public">
<?php
}

function public_foot(): void { ?>
</body>
</html>
<?php }
