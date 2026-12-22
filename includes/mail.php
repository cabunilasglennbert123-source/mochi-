<?php
/* WHAT THIS FILE DOES: Sends the 6-digit verification code by Gmail. */
/* Sends the 6-digit login code by email, through Gmail.
   The Gmail address and its App Password are NOT written here.
   Put them in includes/config.local.php (see config.local.example.php).
   Use a Gmail "App Password" (myaccount.google.com/apppasswords), not your normal password. */
if (!defined('MAIL_USER')) define('MAIL_USER', '');
if (!defined('MAIL_PASS')) define('MAIL_PASS', '');

function send_login_code(string $to, string $code): bool {
    $s = @stream_socket_client('ssl://smtp.gmail.com:465', $no, $err, 15);
    if (!$s) { error_log('Mochi mail: ' . $err); return false; }
    stream_set_timeout($s, 15);
    $say = function (?string $cmd, string $want) use ($s): void {
        if ($cmd !== null) fwrite($s, $cmd . "\r\n");
        do { $line = fgets($s, 1024); } while ($line !== false && substr($line, 3, 1) === '-');
        if ($line === false || strpos($line, $want) !== 0) throw new RuntimeException('SMTP: ' . $line);
    };
    try {
        $say(null, '220');
        $say('EHLO lovevault', '250');
        $say('AUTH LOGIN', '334');
        $say(base64_encode(MAIL_USER), '334');
        $say(base64_encode(str_replace(' ', '', MAIL_PASS)), '235');
        $say('MAIL FROM:<' . MAIL_USER . '>', '250');
        $say('RCPT TO:<' . $to . '>', '250');
        $say('DATA', '354');
        $say(implode("\r\n", [
            'Date: ' . date('r'),
            'From: Mochi <' . MAIL_USER . '>',
            'To: <' . $to . '>',
            'Subject: Mochi - verification code',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            '',
            '<p>Your Mochi verification code is:</p>',
            '<h2>' . $code . '</h2>',
            '<p>It works for 10 minutes. If you did not ask for it, ignore this email.</p>',
            '.',
        ]), '250');
        fwrite($s, "QUIT\r\n");
        return true;
    } catch (RuntimeException $e) {
        error_log('Mochi mail: ' . $e->getMessage());
        return false;
    } finally {
        fclose($s);
    }
}

function send_password_reset(string $to, string $url): bool {
    $s = @stream_socket_client('ssl://smtp.gmail.com:465', $no, $err, 15);
    if (!$s) { error_log('Mochi mail reset: ' . $err); return false; }
    stream_set_timeout($s, 15);
    $say = function (?string $cmd, string $want) use ($s): void {
        if ($cmd !== null) fwrite($s, $cmd . "\r\n");
        do { $line = fgets($s, 1024); } while ($line !== false && substr($line, 3, 1) === '-');
        if ($line === false || strpos($line, $want) !== 0) throw new RuntimeException('SMTP: ' . $line);
    };
    try {
        $say(null, '220'); $say('EHLO lovevault', '250'); $say('AUTH LOGIN', '334');
        $say(base64_encode(MAIL_USER), '334');
        $say(base64_encode(str_replace(' ', '', MAIL_PASS)), '235');
        $say('MAIL FROM:<' . MAIL_USER . '>', '250'); $say('RCPT TO:<' . $to . '>', '250'); $say('DATA', '354');
        $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
        $say(implode("\r\n", [
            'Date: ' . date('r'), 'From: Mochi <' . MAIL_USER . '>', 'To: <' . $to . '>',
            'Subject: Mochi - password reset', 'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8', '',
            '<p>We received a request to reset your Mochi password.</p>',
            '<p><a href="' . $safeUrl . '">Reset my password</a></p>',
            '<p>This link expires in 30 minutes. If you did not request this, you can ignore this email.</p>', '.',
        ]), '250');
        fwrite($s, "QUIT\r\n"); return true;
    } catch (RuntimeException $e) { error_log('Mochi mail reset: ' . $e->getMessage()); return false; }
    finally { fclose($s); }
}
