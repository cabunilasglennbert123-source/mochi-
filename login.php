<?php
/* WHAT THIS FILE DOES: Login, sign-up (with email code), Google sign-in and password reset all live here. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/layout.php';
require __DIR__ . '/includes/public.php';
require __DIR__ . '/includes/google.php';
require __DIR__ . '/includes/mail.php';

start_session();
if (current_user()) redirect('home.php');

function schema(): void {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(__DIR__ . '/includes/schema.sql')))) as $sql) db()->exec($sql);
}
/* Shared tables: who belongs to which space. */
function setup_accounts(): void {
    db()->exec('CREATE TABLE IF NOT EXISTS accounts (email VARCHAR(190) PRIMARY KEY, space INT NULL, user_id INT NULL, invite INT NULL, sent_at INT NOT NULL DEFAULT 0)');
    db()->exec('CREATE TABLE IF NOT EXISTS spaces (id INT AUTO_INCREMENT PRIMARY KEY, created_at DATETIME NOT NULL)');
    db()->exec('CREATE TABLE IF NOT EXISTS login_attempts (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, attempted_at DATETIME NOT NULL)');
    db()->exec('CREATE TABLE IF NOT EXISTS password_resets (email VARCHAR(190) PRIMARY KEY, token_hash VARCHAR(255) NOT NULL, expires_at INT NOT NULL)');
    if (!q("SHOW COLUMNS FROM accounts LIKE 'pass'")->fetch()) db()->exec('ALTER TABLE accounts ADD pass VARCHAR(255) NULL');
    if (!q("SHOW COLUMNS FROM accounts LIKE 'uname'")->fetch()) db()->exec('ALTER TABLE accounts ADD uname VARCHAR(30) NULL UNIQUE');
    // Keep the accounts of a space that was set up before (space 0).
    if ((int)q('SELECT COUNT(*) FROM accounts')->fetchColumn() === 0) {
        foreach ((array)json_decode(setting('google_emails'), true) as $mail => $who) {
            $id = q('SELECT id FROM users WHERE username = ? OR display_name = ?', [$who, $who])->fetchColumn();
            if ($id) q('INSERT INTO accounts (email, space, user_id) VALUES (?, 0, ?)', [strtolower((string)$mail), $id]);
        }
    }
}
function enter(int $space, int $uid): void {
    session_regenerate_id(true);
    $_SESSION['space'] = $space;
    $_SESSION['uid'] = $uid;
    unset($_SESSION['verified'], $_SESSION['csrf']);
    redirect('home.php');
}

/* Creates the account (new space, or the partner's space when the invite code is right). Returns an error text. */
function register(string $email, string $name, string $code, ?string $hash): string {
    if (substr($email, -10) !== '@gmail.com') return 'Only Gmail addresses can create an account.';
    if ($name === '') return 'Type your name.';
    $uname = strtolower(trim((string)($_POST['uname'] ?? '')));
    if (!preg_match('/^[a-z0-9_.]{3,30}$/', $uname)) return 'Username: 3 to 30 letters, numbers, dot or underscore.';
    if (q('SELECT 1 FROM accounts WHERE uname = ?', [$uname])->fetch()) return 'That username is taken.';
    if ($code !== '') {
        [$sid, $key] = array_pad(explode('-', strtolower($code), 2), 2, '');
        $_SESSION['space'] = (int)$sid;
        try {
            $real = (string)q("SELECT v FROM settings WHERE k = 'invite_code'")->fetchColumn();
            $full = (int)q('SELECT COUNT(*) FROM users')->fetchColumn() >= 2;
        } catch (PDOException $e) { $real = ''; $full = false; }
        if ($real === '' || !hash_equals($real, $key) || $full) {
            unset($_SESSION['space']);
            note_failed_login();
            return 'That invite code does not work.';
        }
        $space = (int)$sid;
    } else {
        q('INSERT INTO spaces (created_at) VALUES (?)', [now()]);
        $space = (int)db()->lastInsertId();
        $_SESSION['space'] = $space;
        schema();
    }
    q('INSERT INTO users (username, display_name, password_hash, emoji, created_at) VALUES (?,?,?,?,?)',
        ['u' . bin2hex(random_bytes(8)), $name, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), '💗', now()]);
    $uid = (int)db()->lastInsertId();
    foreach (['', '/original', '/medium', '/thumb'] as $d) if (!is_dir(upload_dir() . $d)) mkdir(upload_dir() . $d, 0775, true);
    q('INSERT INTO accounts (email, space, user_id, pass) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE space = VALUES(space), user_id = VALUES(user_id), pass = VALUES(pass)', [$email, $space, $uid, $hash]);
    q('UPDATE accounts SET uname = ? WHERE email = ?', [$uname, $email]);
    enter($space, $uid);
    return '';
}

$error = '';
setup_accounts();
/* Checks a partner code BEFORE the verification email is sent, so a wrong code is caught early. Returns '' when it is fine. */
function invite_error(string $code): string {
    [$sid, $key] = array_pad(explode('-', $code, 2), 2, '');
    $old = $_SESSION['space'] ?? null;
    $_SESSION['space'] = (int)$sid;
    try {
        $real = (string)q("SELECT v FROM settings WHERE k = 'invite_code'")->fetchColumn();
        $full = (int)q('SELECT COUNT(*) FROM users')->fetchColumn() >= 2;
    } catch (PDOException $e) { $real = ''; $full = false; }
    if ($old === null) unset($_SESSION['space']); else $_SESSION['space'] = $old;
    if ($real === '' || !hash_equals($real, $key)) { note_failed_login(); return 'That partner code does not work. Check it with your partner.'; }
    if ($full) return 'That space already has two people.';
    return '';
}

$action = (string)($_POST['action'] ?? '');
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$name = str_cut(trim((string)($_POST['name'] ?? ($_SESSION['pending_signup']['name'] ?? ''))), 60);
$code = strtolower(preg_replace('/\s+/', '', (string)($_POST['invite'] ?? $_GET['invite'] ?? '')));
$pass = (string)($_POST['password'] ?? '');
$pending = $_SESSION['pending_signup'] ?? null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '') {
    check_csrf();
    $verified = (string)($_SESSION['verified'] ?? '');
    $find = fn(string $m) => q('SELECT * FROM accounts WHERE email = ?', [$m])->fetch();
    if ($action === 'google') {
        try {
            $c = verify_google_token((string)($_POST['credential'] ?? ''), (string)($_SESSION['g_nonce'] ?? ''));
            unset($_SESSION['g_nonce']);
            $m = strtolower((string)$c['email']);
            $acc = $find($m);
            if ($acc && $acc['user_id']) enter((int)$acc['space'], (int)$acc['user_id']);
            $_SESSION['verified'] = $m;
        } catch (RuntimeException $e) { $error = $e->getMessage(); }
    } elseif ($action === 'send_code') {
        $uname = strtolower(trim((string)($_POST['uname'] ?? '')));
        $acc = $find($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || substr($email, -10) !== '@gmail.com') $error = 'Use a Gmail address.';
        elseif ($acc && $acc['user_id']) $error = 'That Gmail already has an account. Log in instead.';
        elseif ($name === '') $error = 'Type your name.';
        elseif (!preg_match('/^[a-z0-9_.]{3,30}$/', $uname)) $error = 'Username: 3 to 30 letters, numbers, dot or underscore.';
        elseif (q('SELECT 1 FROM accounts WHERE uname = ? AND email <> ?', [$uname, $email])->fetch()) $error = 'That username is taken.';
        elseif (strlen($pass) < 8) $error = 'The password needs at least 8 characters.';
        elseif ($pass !== (string)($_POST['password2'] ?? '')) $error = 'The two passwords do not match.';
        elseif ($code !== '' && ($inviteError = invite_error($code)) !== '') $error = $inviteError;
        else {
            $vcode = (string)random_int(100000, 999999);
            $_SESSION['pending_signup'] = ['email'=>$email,'name'=>$name,'uname'=>$uname,'hash'=>password_hash($pass,PASSWORD_DEFAULT),'code_hash'=>password_hash($vcode,PASSWORD_DEFAULT),'expires'=>time()+600,'attempts'=>0,'invite'=>$code];
            if (send_login_code($email, $vcode)) $_SESSION['signup_code_sent'] = true;
            else { unset($_SESSION['pending_signup'], $_SESSION['signup_code_sent']); $error = 'Could not send the verification email. Please check the mail settings and try again.'; }
        }
    } elseif ($action === 'verify_code') {
        $pending = $_SESSION['pending_signup'] ?? null;
        $entered = trim((string)($_POST['verification_code'] ?? ''));
        if (!$pending || empty($_SESSION['signup_code_sent'])) $error = 'Please request a new verification code.';
        elseif (time() > (int)$pending['expires']) { unset($_SESSION['pending_signup'], $_SESSION['signup_code_sent']); $error = 'The code expired. Please sign up again.'; }
        elseif ((int)$pending['attempts'] >= 5) { unset($_SESSION['pending_signup'], $_SESSION['signup_code_sent']); $error = 'Too many incorrect codes. Please sign up again.'; }
        elseif (!preg_match('/^\d{6}$/', $entered) || !password_verify($entered, $pending['code_hash'])) {
            $_SESSION['pending_signup']['attempts'] = (int)$pending['attempts'] + 1; $error = 'Incorrect verification code. Please try again.';
        } else {
            $_SESSION['verified'] = $pending['email']; $_SESSION['verified_signup'] = $pending;
            unset($_SESSION['pending_signup'], $_SESSION['signup_code_sent']);
            redirect('login.php?signup=1&verified=1');
        }
    } elseif ($action === 'create' && $verified !== '') {
        $data = $_SESSION['verified_signup'] ?? null;
        if ($data && $data['email'] === $verified) {
            $_POST['uname'] = $data['uname'];
            $error = register($verified, $data['name'], (string)($data['invite'] ?? ''), $data['hash']);
            if ($error === '') unset($_SESSION['verified_signup']);
        } elseif (!empty($_POST['name']) && !empty($_POST['uname'])) {
            $error = register($verified, str_cut(trim((string)$_POST['name']),60), (string)($_POST['invite'] ?? ''), null);
        } else $error = 'Please verify your Gmail address first.';
    } elseif ($action === 'forgot_request') {
        $acc = $find($email);
        // Always show the same response to avoid revealing which addresses have accounts.
        $forgotMessage = 'If that Gmail is registered, a password reset link has been sent.';
        if ($acc && $acc['user_id']) {
            $token = bin2hex(random_bytes(32));
            q('REPLACE INTO password_resets (email, token_hash, expires_at) VALUES (?,?,?)', [$email, password_hash($token, PASSWORD_DEFAULT), time() + 1800]);
            $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
            $base = ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
            $resetUrl = $base . '/login.php?reset=' . rawurlencode($token) . '&email=' . rawurlencode($email);
            if (!send_password_reset($email, $resetUrl)) {
                q('DELETE FROM password_resets WHERE email = ?', [$email]);
                $error = 'Could not send the reset email. Please check the mail settings and try again.';
            }
        }
        if ($error === '') $success = $forgotMessage;
    } elseif ($action === 'reset_password') {
        $resetEmail = strtolower(trim((string)($_POST['reset_email'] ?? '')));
        $token = trim((string)($_POST['reset_token'] ?? ''));
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');
        $row = q('SELECT * FROM password_resets WHERE email = ?', [$resetEmail])->fetch();
        if (!$row || time() > (int)$row['expires_at'] || !password_verify($token, $row['token_hash'])) $error = 'This password reset link is invalid or expired. Please request another one.';
        elseif (strlen($newPass) < 8) $error = 'Your new password must be at least 8 characters.';
        elseif ($newPass !== $confirmPass) $error = 'The passwords do not match.';
        else {
            q('UPDATE accounts SET pass = ? WHERE email = ?', [password_hash($newPass, PASSWORD_DEFAULT), $resetEmail]);
            q('DELETE FROM password_resets WHERE email = ?', [$resetEmail]);
            $success = 'Your password has been changed. You can now log in.';
            $resetDone = true;
        }
    } elseif ($action === 'login') {
        $acc = q('SELECT * FROM accounts WHERE email = ? OR uname = ?', [$email, $email])->fetch();
        if ($acc && $acc['user_id'] && $acc['pass'] && password_verify($pass, $acc['pass'])) enter((int)$acc['space'], (int)$acc['user_id']);
        note_failed_login(); $error = 'That login and password do not match.';
    }
}
$verified = (string)($_SESSION['verified'] ?? '');
$pending = $_SESSION['pending_signup'] ?? null;
if (empty($_SESSION['g_nonce'])) $_SESSION['g_nonce'] = bin2hex(random_bytes(16));
$signup = isset($_GET['signup']);
$forgot = isset($_GET['forgot']);
$resetToken = (string)($_GET['reset'] ?? '');
$resetEmail = strtolower(trim((string)($_GET['email'] ?? '')));
$resetMode = $resetToken !== '' && $resetEmail !== '';
$success = $success ?? '';
$resetDone = $resetDone ?? false;
$title = 'Mochi';
public_head('Log in', $title);
?>
<main class="login">
  <div class="login-art" aria-hidden="true">
    <span class="drift d1"><?= icon('heart', 'filled') ?></span>
    <span class="drift d2"><?= icon('heart', 'filled') ?></span>
    <span class="drift d3"><?= icon('heart', 'filled') ?></span>
    <span class="drift d4"><?= icon('heart', 'filled') ?></span>
  </div>
  <div class="login-card">
    <div class="print print-sm" aria-hidden="true">
      <div class="print-photo"><?= icon('heart', 'filled') ?></div>
      <div class="print-cap"><?= h($title) ?></div>
    </div>
    <h1 class="display"><?= $resetMode ? 'Reset password' : ($forgot ? 'Forgot password' : ($verified || $signup ? 'Create account' : 'Welcome back')) ?></h1>
    <p class="muted"><?= $verified ? h($verified) : ($signup ? 'Sign up with your Gmail.' : 'Log in to your space.') ?></p>
    <?php if ($error): ?><p class="alert" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="alert success" role="status"><?= h($success) ?></p><?php endif; ?>
    <?php if ($resetMode && !$resetDone): ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="reset_password">
      <input type="hidden" name="reset_email" value="<?= h($resetEmail) ?>">
      <input type="hidden" name="reset_token" value="<?= h($resetToken) ?>">
      <label class="field"><span>New password</span><input type="password" name="new_password" minlength="8" autocomplete="new-password" required></label>
      <label class="field"><span>Confirm new password</span><input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required></label>
      <button class="btn btn-primary btn-block" type="submit">Save new password</button>
    </form>
    <?php elseif ($forgot): ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="forgot_request">
      <p class="muted">Enter the Gmail address linked to your Mochi account. We'll email you a password reset link.</p>
      <label class="field"><span>Gmail</span><input type="email" name="email" value="<?= h($email) ?>" placeholder="you@gmail.com" required></label>
      <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
      <a class="login-back-link" href="login.php">Back to log in</a>
    </form>
    <?php elseif ($verified && !empty($_SESSION['verified_signup'])): ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="create">
      <p class="muted">Your Gmail address has been verified. You can now create your account.</p>
      <button class="btn btn-primary btn-block" type="submit">Create account</button>
    </form>
    <?php elseif ($verified): ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="create">
      <label class="field"><span>Your name</span><input type="text" name="name" maxlength="60" required></label>
      <label class="field"><span>Username</span><input type="text" name="uname" maxlength="30" required></label>
      <?php if (empty($_SESSION['verified_signup'])): ?><label class="field"><span>Partner code (optional)</span><input type="text" name="invite" value="<?= h($code) ?>" placeholder="Paste your partner's code" autocapitalize="none" autocomplete="off" spellcheck="false"></label><?php else: ?><input type="hidden" name="invite" value="<?= h($code) ?>"><?php endif; ?>
      <button class="btn btn-primary btn-block" type="submit">Create account</button>
    </form>
    <?php elseif ($pending && !empty($_SESSION['signup_code_sent'])): ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="verify_code">
      <p class="muted">We sent a 6-digit verification code to <?= h($pending['email']) ?>. Enter it below. The code expires in 10 minutes.</p>
      <label class="field"><span>Gmail verification code</span><input type="text" name="verification_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="Enter 6-digit code" required></label>
      <button class="btn btn-primary btn-block" type="submit">Verify Gmail</button>
    </form>
    <?php else: ?>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <?php if ($signup): ?>
      <label class="field"><span>Your name</span><input type="text" name="name" value="<?= h($name) ?>" maxlength="60" required></label>
      <label class="field"><span>Username</span><input type="text" name="uname" value="<?= h($_POST['uname'] ?? '') ?>" maxlength="30" autocapitalize="none" autocomplete="username" required></label>
      <?php endif; ?>
      <label class="field"><span><?= $signup ? 'Gmail' : 'Gmail or username' ?></span><input type="<?= $signup ? 'email' : 'text' ?>" name="email" value="<?= h($email) ?>" placeholder="you@gmail.com" <?= $signup ? 'pattern=".+@[Gg][Mm][Aa][Ii][Ll]\\.[Cc][Oo][Mm]" title="Use a Gmail address (@gmail.com)"' : '' ?> required></label>
      <label class="field"><span>Password</span><span class="password-wrap"><input id="loginPassword" type="password" name="password" <?= $signup ? 'minlength="8" autocomplete="new-password"' : 'autocomplete="current-password"' ?> required><button class="password-eye" type="button" id="togglePassword" aria-label="Show password" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" aria-hidden="true"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.8M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.1 0 2.1-.2 3-.5"/></svg></button></span></label>
      <?php if ($signup): ?><label class="field"><span>Password again</span><input type="password" name="password2" autocomplete="new-password" required></label><?php endif; ?>
      <?php if ($signup): ?><label class="field"><span>Partner code (optional)</span><input type="text" name="invite" value="<?= h($code) ?>" placeholder="Paste your partner's code" autocapitalize="none" autocomplete="off" spellcheck="false"></label>
      <p class="muted">Have a partner already? Type the code from their Invite partner page. Leave it empty to start your own space.</p><?php endif; ?>
      <button class="btn btn-primary btn-block" name="action" value="<?= $signup ? 'send_code' : 'login' ?>"><?= $signup ? 'Send verification code' : 'Log in' ?></button>
    </form>
    <?php if (!$signup): ?><a class="forgot-link" href="login.php?forgot=1">Forgot password?</a><?php endif; ?>
    <script>
    (function () {
      var toggle = document.getElementById('togglePassword');
      var password = document.getElementById('loginPassword');
      if (!toggle || !password) return;
      toggle.addEventListener('click', function () {
        var visible = password.type === 'password';
        password.type = visible ? 'text' : 'password';
        toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
        toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        toggle.classList.toggle('is-visible', visible);
      });
    })();
    </script>
    <?php endif; ?>
    <?php if ($resetDone): ?><a class="btn btn-primary btn-block" href="login.php">Back to log in</a><?php endif; ?>
    <?php if (!$verified && !$pending && !$forgot && !$resetMode): ?>
    <div style="display:grid;justify-items:center;gap:12px;margin-top:14px">
      <span class="muted small">or</span>
      <style>
        /* The Google button looks like the other buttons; Google's real (invisible) button sits on top to catch the tap */
        .g-wrap { position: relative; width: 100%; min-height: 44px; border-radius: 999px; overflow: hidden; }
        .g-fake { pointer-events: none; gap: 10px; }
        .g-wrap:active .g-fake { transform: scale(.97); }
        .g-real { position: absolute; left: 0; top: 0; width: 100%; height: 40px; transform: scaleY(1.1); transform-origin: top; opacity: .01; overflow: hidden; display: flex; justify-content: center; }
      </style>
      <div class="g-wrap" id="gWrap">
        <span class="btn btn-ghost btn-block g-fake" aria-hidden="true">
          <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/><path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/></svg>
          <?= $signup ? 'Sign up with Google' : 'Continue with Google' ?>
        </span>
        <div id="gBtn" class="g-real"></div>
      </div>
      <a class="btn btn-ghost btn-block" href="login.php<?= $signup ? '' : '?signup=1' ?>"><?= $signup ? 'I already have an account' : 'Create account' ?></a>
    </div>
    <form method="post" id="gForm" hidden>
      <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
      <input type="hidden" name="action" value="google">
      <input type="hidden" name="credential" id="gCred">
    </form>
    <script>
    function lvGoogle() {
      google.accounts.id.initialize({
        client_id: <?= json_encode(google_client_id()) ?>,
        nonce: <?= json_encode($_SESSION['g_nonce']) ?>,
        callback: function (r) { document.getElementById('gCred').value = r.credential; document.getElementById('gForm').submit(); }
      });
      google.accounts.id.renderButton(document.getElementById('gBtn'), { theme: 'outline', size: 'large', shape: 'pill', width: Math.min(400, Math.max(200, Math.floor(document.getElementById('gWrap').offsetWidth))), locale: 'en', text: <?= json_encode($signup ? 'signup_with' : 'continue_with') ?> });
    }
    </script>
    <script src="https://accounts.google.com/gsi/client?hl=en" async defer onload="lvGoogle()"></script>
    <?php elseif ($pending): ?><p class="muted" style="text-align:center;margin-top:14px"><a href="login.php?signup=1">Back to sign up</a></p><?php endif; ?>
  </div>
</main>
<?php public_foot();