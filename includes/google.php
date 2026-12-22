<?php
/* WHAT THIS FILE DOES: Checks the Google sign-in token is real before letting someone in. */
/* Google sign-in. The Client ID is public, not a password. */
// Put your own Client ID in includes/config.local.php to use your own Google project.
if (!defined('GOOGLE_CLIENT_ID')) define('GOOGLE_CLIENT_ID', '900987362478-abdt0ggbevsjusmtj0v9cluvjqs6se6m.apps.googleusercontent.com');
const GOOGLE_JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
function google_client_id(): string { return GOOGLE_CLIENT_ID; }

function b64url_decode(string $s): string { return (string)base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true); }

function http_get_text(string $url): string {
    if (function_exists('curl_init')) {
        $c = curl_init($url);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_FOLLOWLOCATION => true]);
        $r = curl_exec($c);
        $err = curl_error($c); $code = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        curl_close($c);
        if (is_string($r) && $code === 200) return $r;
        throw new RuntimeException('Could not reach Google' . ($err ? ' (' . $err . ')' : '') . '.');
    }
    $r = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 10]]));
    if (!is_string($r)) throw new RuntimeException('Could not reach Google. Enable the curl or openssl extension in php.ini.');
    return $r;
}

/** Google's signing keys, cached for an hour in data/ so logging in stays fast. */
function google_keys(bool $force = false): array {
    $file = DATA_DIR . '/google_jwks.json';
    if (!$force && is_file($file) && filemtime($file) > time() - 3600) {
        $j = json_decode((string)@file_get_contents($file), true);
        if (is_array($j) && !empty($j['keys'])) return $j['keys'];
    }
    $j = json_decode(http_get_text(GOOGLE_JWKS_URL), true);
    if (!is_array($j) || empty($j['keys'])) throw new RuntimeException('Google sent keys we could not read.');
    @file_put_contents($file, json_encode($j), LOCK_EX);
    return $j['keys'];
}

function der_len(int $l): string { if ($l < 128) return chr($l); $b = ltrim(pack('N', $l), "\0"); return chr(0x80 | strlen($b)) . $b; }
function der_int(string $s): string { $s = ltrim($s, "\0"); if ($s === '' || ord($s[0]) > 127) $s = "\0" . $s; return "\x02" . der_len(strlen($s)) . $s; }
function der_seq(string $s): string { return "\x30" . der_len(strlen($s)) . $s; }
function rsa_pem(string $n, string $e): string {
    $rsa = der_seq(der_int($n) . der_int($e));
    $spki = der_seq(der_seq("\x06\x09\x2A\x86\x48\x86\xF7\x0D\x01\x01\x01\x05\x00") . "\x03" . der_len(strlen($rsa) + 1) . "\0" . $rsa);
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($spki), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/** Returns the verified claims of a Google ID token, or throws with a message that is safe to show. */
function verify_google_token(string $jwt, string $nonce): array {
    if (!extension_loaded('openssl')) throw new RuntimeException('The openssl extension is off. Enable extension=openssl in php.ini.');
    $parts = explode('.', $jwt);
    if (count($parts) !== 3) throw new RuntimeException('That sign-in code is not valid.');
    $head = json_decode(b64url_decode($parts[0]), true);
    $claims = json_decode(b64url_decode($parts[1]), true);
    $sig = b64url_decode($parts[2]);
    if (!is_array($head) || !is_array($claims) || $sig === '' || ($head['alg'] ?? '') !== 'RS256' || empty($head['kid'])) throw new RuntimeException('That sign-in code is not valid.');

    $pem = null;
    foreach ([false, true] as $force) {            // second round: Google rotated its keys, fetch fresh ones
        foreach (google_keys($force) as $k) {
            if (($k['kid'] ?? '') === $head['kid'] && ($k['kty'] ?? '') === 'RSA') { $pem = rsa_pem(b64url_decode($k['n']), b64url_decode($k['e'])); break 2; }
        }
    }
    if (!$pem) throw new RuntimeException('That sign-in code is not valid.');
    if (openssl_verify($parts[0] . '.' . $parts[1], $sig, $pem, OPENSSL_ALGO_SHA256) !== 1) throw new RuntimeException('That sign-in code is not valid.');

    $now = time();
    if (!in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) throw new RuntimeException('That sign-in code is not valid.');
    if (($claims['aud'] ?? '') !== google_client_id()) throw new RuntimeException('That sign-in code is for a different app. Check GOOGLE_CLIENT_ID in includes/google.php.');
    if ((int)($claims['exp'] ?? 0) < $now - 30 || (int)($claims['iat'] ?? 0) > $now + 300) throw new RuntimeException('That sign-in code expired. Try again.');
    if ($nonce === '' || !hash_equals($nonce, (string)($claims['nonce'] ?? ''))) throw new RuntimeException('Sign-in check failed. Reload the page and try again.');
    if (!in_array($claims['email_verified'] ?? false, [true, 'true'], true) || empty($claims['email'])) throw new RuntimeException('Your Google email is not verified.');
    return $claims;
}