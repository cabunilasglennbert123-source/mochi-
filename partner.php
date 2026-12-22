<?php
/* WHAT THIS FILE DOES: Invite page: shows the invite code your partner uses to join. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/public.php';
require_login();
$code = (string)q("SELECT v FROM settings WHERE k = 'invite_code'")->fetchColumn();
if ($code === '') { $code = bin2hex(random_bytes(5)); set_setting('invite_code', $code); }
public_head('Invite partner', 'Mochi');
?>
<main class="login"><div class="login-card">
  <h1 class="display">Invite your partner</h1>
  <p class="muted">Give this code only to your partner. When they tap Create account and type it in "Partner code", you will share one space.</p>
  <label class="field"><span>Partner code</span><input type="text" readonly onclick="this.select()" value="<?= h(space_id() . '-' . $code) ?>"></label>
  <p class="muted">Or send this link instead. It fills in the code for them.</p>
  <input type="text" readonly onclick="this.select()" value="<?= h((is_https() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . app_path() . 'login.php?signup=1&invite=' . space_id() . '-' . $code) ?>">
  <p><a href="home.php">Back</a></p>
</div></main>
<?php public_foot();