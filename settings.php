<?php
/* WHAT THIS FILE DOES: Settings page: theme, names, anniversary date, backup, offline options. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/layout.php';

$me = require_login();
$uid = (int)$me['id'];
$flash = ''; $flashType = 'ok';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $form = (string)($_POST['form'] ?? '');
    if ($form === 'story') {
        $title = str_cut(trim((string)($_POST['title'] ?? '')), 60);
        $ann = trim((string)($_POST['anniversary'] ?? ''));
        if ($title === '') { $flash = 'Give your space a name.'; $flashType = 'bad'; }
        elseif ($ann !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ann)) { $flash = 'Pick a valid date.'; $flashType = 'bad'; }
        else { set_setting('couple_title', $title); set_setting('anniversary', $ann); $flash = 'Saved.'; }
    } elseif ($form === 'profile') {
        $name = str_cut(trim((string)($_POST['display_name'] ?? '')), 60);
        $emoji = str_cut(trim((string)($_POST['emoji'] ?? '')), 8);
        if ($name === '') { $flash = 'Your name cannot be empty.'; $flashType = 'bad'; }
        else { q('UPDATE users SET display_name = ?, emoji = ? WHERE id = ?', [$name, $emoji ?: '💗', $uid]); $flash = 'Profile saved.'; }
    } elseif ($form === 'password') {
        $cur = (string)($_POST['current'] ?? ''); $n1 = (string)($_POST['new1'] ?? ''); $n2 = (string)($_POST['new2'] ?? '');
        $hash = (string)q('SELECT pass FROM accounts WHERE space = ? AND user_id = ?', [space_id(), $uid])->fetchColumn();
        if ($hash !== '' && !password_verify($cur, $hash)) { $flash = 'Your current password is not right.'; $flashType = 'bad'; }
        elseif (strlen($n1) < 8) { $flash = 'The new password needs at least 8 characters.'; $flashType = 'bad'; }
        elseif ($n1 !== $n2) { $flash = 'The two new passwords do not match.'; $flashType = 'bad'; }
        else { q('UPDATE accounts SET pass = ? WHERE space = ? AND user_id = ?', [password_hash($n1, PASSWORD_DEFAULT), space_id(), $uid]); $flash = 'Password changed.'; }
    }
    $me = q('SELECT id, username, display_name, emoji FROM users WHERE id = ?', [$uid])->fetch();
}

$bytes = (int)q('SELECT COALESCE(SUM(bytes),0) FROM photos')->fetchColumn();
$photos = (int)q('SELECT COUNT(*) FROM photos')->fetchColumn();
function fmt_bytes(int $b): string { $u = ['B', 'KB', 'MB', 'GB']; $i = 0; $f = (float)$b; while ($f >= 1024 && $i < 3) { $f /= 1024; $i++; } return round($f, $i ? 1 : 0) . ' ' . $u[$i]; }

page_head('Settings', 'settings');
?>
<div class="page-head"><div><h1 class="display">Settings</h1><p class="muted">Signed in as <?= h($me['display_name']) ?></p></div></div>
<?php if ($flash): ?><p class="alert <?= $flashType === 'ok' ? 'alert-ok' : '' ?>" role="status"><?= h($flash) ?></p><?php endif; ?>

<div class="settings">
  <form class="card pad" method="post">
    <h2 class="h3">Our story</h2>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="form" value="story">
    <label class="field"><span>Name of our space</span><input name="title" maxlength="60" value="<?= h(setting('couple_title', 'Our Story')) ?>" required></label>
    <label class="field"><span>The day we got together</span><input type="date" name="anniversary" value="<?= h(setting('anniversary')) ?>" max="<?= date('Y-m-d') ?>"></label>
    <button class="btn btn-primary" type="submit">Save</button>
  </form>

  <form class="card pad" method="post">
    <h2 class="h3">My profile</h2>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="form" value="profile">
    <label class="field"><span>Name</span><input name="display_name" maxlength="60" placeholder="Your name" value="<?= h($me['display_name']) ?>" required></label>
    <label class="field"><span>Emoji</span><input name="emoji" maxlength="8" value="<?= h($me['emoji']) ?>"></label>
    <button class="btn btn-primary" type="submit">Save</button>
  </form>

  <section class="card pad">
    <h2 class="h3">My partner</h2>
    <p><a class="btn btn-primary" href="partner.php">Invite partner</a></p>
  </section>

  <form class="card pad" method="post" autocomplete="off">
    <h2 class="h3">Change my password</h2>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>"><input type="hidden" name="form" value="password">
    <label class="field"><span>Current password</span><input type="password" name="current" autocomplete="current-password"></label>
    <label class="field"><span>New password</span><input type="password" name="new1" minlength="8" autocomplete="new-password" required></label>
    <label class="field"><span>New password again</span><input type="password" name="new2" minlength="8" autocomplete="new-password" required></label>
    <button class="btn btn-primary" type="submit">Change password</button>
  </form>

  <section class="card pad">
    <h2 class="h3">Look</h2>
    <p class="muted small">Pick any color you like and everything turns soft and cozy in it. Saved on this device only.</p>
    <div class="themes" id="themes">
      <button type="button" class="theme-opt" data-theme="soft"><span class="sw sw-soft"></span>Cozy pastel<small>light, soft color</small></button>
      <button type="button" class="theme-opt" data-theme="safelight"><span class="sw sw-safe"></span>Night cuddle<small>dark, gentle glow</small></button>
    </div>
    <h3 class="h3 hue-h">My color</h3>
    <div class="hues" id="hues">
      <button type="button" class="hue-opt" data-hue="340" style="--sw:340" aria-label="Bubblegum" title="Bubblegum"></button>
      <button type="button" class="hue-opt" data-hue="15" style="--sw:15" aria-label="Peach" title="Peach"></button>
      <button type="button" class="hue-opt" data-hue="42" style="--sw:42" aria-label="Butter" title="Butter"></button>
      <button type="button" class="hue-opt" data-hue="140" style="--sw:140" aria-label="Mint" title="Mint"></button>
      <button type="button" class="hue-opt" data-hue="185" style="--sw:185" aria-label="Aqua" title="Aqua"></button>
      <button type="button" class="hue-opt" data-hue="205" style="--sw:205" aria-label="Sky" title="Sky"></button>
      <button type="button" class="hue-opt" data-hue="265" style="--sw:265" aria-label="Lavender" title="Lavender"></button>
      <button type="button" class="hue-opt" data-hue="305" style="--sw:305" aria-label="Orchid" title="Orchid"></button>
    </div>
    <label class="field hue-field"><span>Or mix your own</span><input type="range" class="hue-range" id="hue" min="0" max="360" step="1" value="340" aria-label="Pick a color"></label>
  </section>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var A = window.LVApp; if (!A) return;
  var range = document.getElementById('hue');
  function paint() {
    var h = A.currentHue();
    range.value = h;
    A.$$('.hue-opt').forEach(function (b) { var on = +b.dataset.hue === h; b.classList.toggle('on', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
  }
  A.$$('.hue-opt').forEach(function (b) { b.addEventListener('click', function () { A.setHue(b.dataset.hue); paint(); }); });
  range.addEventListener('input', function () { A.setHue(range.value); paint(); });
  paint();
});
</script>

  <section class="card pad" id="appCard">
    <h2 class="h3">App &amp; offline</h2>
    <ul class="status-list">
      <li><span>Offline support</span><strong id="swState">Checking…</strong></li>
      <li><span>Waiting to sync</span><strong id="queueState">0 changes</strong></li>
    </ul>
    <div class="btn-row">
      <button type="button" class="btn btn-primary" id="installBtn" hidden>Install on this device</button>
      <button type="button" class="btn btn-ghost" id="offlineFavs">Save my hearts for offline</button>
      <button type="button" class="btn btn-ghost" id="clearCache">Clear offline copies</button>
    </div>
    <p class="muted small" id="iosHint" hidden>On iPhone: tap Share, then “Add to Home Screen”.</p>
    <p class="muted small" id="httpsHint" hidden>Offline mode and installing need a secure (https) address. See README.md, “Using it on her phone”.</p>
    <p class="muted small" id="offlineMsg"></p>
  </section>

  <section class="card pad">
    <h2 class="h3">Backup</h2>
    <p class="muted"><?= plural($photos, 'photo') ?> · <?= h(fmt_bytes($bytes)) ?> of originals.</p>
    <p class="muted small">Downloads a zip with every photo (original, medium, thumbnail) and a database file. Keep a copy somewhere other than this computer.</p>
    <a class="btn btn-ghost" href="backup.php?t=<?= h(csrf_token()) ?>"><?= icon('download') ?> Download backup</a>
    <a class="btn btn-ghost" href="backup.php?t=<?= h(csrf_token()) ?>&amp;lite=1"><?= icon('download') ?> Backup without videos</a>
  </section>
</div>
<?php page_foot(['settings.js']);