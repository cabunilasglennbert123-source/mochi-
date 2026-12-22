<?php
/* WHAT THIS FILE DOES: Handles uploaded files: checks the file type, saves the original, makes small thumbnails, reads the photo date. */
declare(strict_types=1);

const ALLOWED_MIME = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

/** Videos we accept (the browser has to be able to play them). */
const ALLOWED_VIDEO_MIME = [
    'video/mp4'       => 'mp4',
    'video/quicktime' => 'mov',
    'video/webm'      => 'webm',
    'video/x-m4v'     => 'm4v',
    'video/3gpp'      => '3gp',
];

/** If the server has ffmpeg (many hosts do, XAMPP usually does not), grab a still frame from a video. */
function ffmpeg_poster(string $src, string $dst): bool {
    if (!function_exists('exec')) return false;
    $off = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    if (in_array('exec', $off, true)) return false;
    $bin = stripos(PHP_OS, 'WIN') === 0 ? 'ffmpeg.exe' : 'ffmpeg';
    foreach (['-ss 1 ', ''] as $seek) {   // very short clips have no frame at 1s, so retry from the start
        $cmd = escapeshellarg($bin) . ' -y -loglevel error ' . $seek . '-i ' . escapeshellarg($src) . ' -frames:v 1 -vf ' . escapeshellarg("scale='min(1280,iw)':-2") . ' ' . escapeshellarg($dst) . ' 2>&1';
        @exec($cmd, $out, $rc);
        if ($rc === 0 && is_file($dst) && filesize($dst) > 0) return true;
    }
    return false;
}

function ensure_dirs(): void {
    foreach (['original', 'medium', 'thumb'] as $d) {
        $p = upload_dir() . '/' . $d;
        if (!is_dir($p)) @mkdir($p, 0775, true);
    }
}

function upload_error_msg(int $code): string {
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'This photo is bigger than the server allows (limit ' . ini_get('upload_max_filesize') . ').';
        case UPLOAD_ERR_PARTIAL: return 'The upload was cut off. Try again.';
        case UPLOAD_ERR_NO_FILE: return 'No file was received.';
        default: return 'The server could not save this photo (error ' . $code . ').';
    }
}

function ini_bytes(string $v): int {
    $v = trim($v);
    if ($v === '') return 0;
    $n = (int)$v;
    switch (strtolower(substr($v, -1))) {
        case 'g': $n *= 1024;
        case 'm': $n *= 1024;
        case 'k': $n *= 1024;
    }
    return $n;
}

function max_upload_bytes(): int {
    $a = ini_bytes((string)ini_get('upload_max_filesize'));
    $b = ini_bytes((string)ini_get('post_max_size'));
    $vals = array_filter([$a, $b]);
    return $vals ? min($vals) : 0;
}

/** Create a resized JPEG. Returns [width, height] of the full-size, correctly rotated image. */
function make_derivative(string $src, string $mime, string $dst, int $max, int $quality, int $orient): array {
    $info = @getimagesize($src);
    $w0 = $info ? (int)$info[0] : 0;
    $h0 = $info ? (int)$info[1] : 0;
    if (!function_exists('imagecreatetruecolor')) {
        copy($src, $dst);
        return in_array($orient, [5, 6, 7, 8], true) ? [$h0, $w0] : [$w0, $h0];
    }
    @ini_set('memory_limit', '768M');
    $im = false;
    switch ($mime) {
        case 'image/jpeg': $im = @imagecreatefromjpeg($src); break;
        case 'image/png':  $im = @imagecreatefrompng($src); break;
        case 'image/gif':  $im = @imagecreatefromgif($src); break;
        case 'image/webp': $im = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : false; break;
    }
    if (!$im) {
        copy($src, $dst);
        return in_array($orient, [5, 6, 7, 8], true) ? [$h0, $w0] : [$w0, $h0];
    }
    // Fix phone-camera rotation (GD drops EXIF, so bake it in).
    switch ($orient) {
        case 2: imageflip($im, IMG_FLIP_HORIZONTAL); break;
        case 3: $im = imagerotate($im, 180, 0); break;
        case 4: imageflip($im, IMG_FLIP_VERTICAL); break;
        case 6: $im = imagerotate($im, -90, 0); break;
        case 8: $im = imagerotate($im, 90, 0); break;
    }
    $w = imagesx($im);
    $h = imagesy($im);
    $full = [$w, $h];
    $scale = min(1.0, $max / max($w, $h));
    $nw = max(1, (int)round($w * $scale));
    $nh = max(1, (int)round($h * $scale));
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255)); // flatten transparency
    imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    imageinterlace($out, true);
    imagejpeg($out, $dst, $quality);
    imagedestroy($im);
    imagedestroy($out);
    return $full;
}

/**
 * Validate, store and register one uploaded image.
 * $opt: caption, place, tags, album_id, taken_at, last_modified (ms), unlock_at
 */
function process_upload(array $file, array $opt, int $uid, ?array $poster = null): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException(upload_error_msg((int)$file['error']));
    }
    $tmp = $file['tmp_name'];
    if (!is_uploaded_file($tmp)) throw new RuntimeException('Invalid upload.');

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($tmp);
    $isVideo = isset(ALLOWED_VIDEO_MIME[$mime]);
    if (!$isVideo && !isset(ALLOWED_MIME[$mime])) {
        throw new RuntimeException('This file type is not supported (' . $mime . '). Use JPG, PNG, WEBP, GIF, MP4, MOV or WEBM.');
    }
    if (!$isVideo && !@getimagesize($tmp)) throw new RuntimeException('This file is not a readable image.');

    $hash = sha1_file($tmp);
    $dup = q('SELECT id FROM photos WHERE hash = ?', [$hash])->fetchColumn();
    if ($dup) return ['duplicate' => true, 'id' => (int)$dup];

    ensure_dirs();
    $ext = $isVideo ? ALLOWED_VIDEO_MIME[$mime] : ALLOWED_MIME[$mime];
    $base = bin2hex(random_bytes(10));
    $orig = upload_dir() . "/original/$base.$ext";
    if (!move_uploaded_file($tmp, $orig)) throw new RuntimeException('Could not save the file. Check that the uploads folder is writable.');

    // EXIF: orientation + date taken
    $orient = 1;
    $exifDate = null;
    if (!$isVideo && $mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $ex = @exif_read_data($orig);
        if (is_array($ex)) {
            $orient = (int)($ex['Orientation'] ?? 1);
            $d = $ex['DateTimeOriginal'] ?? ($ex['DateTime'] ?? null);
            if (is_string($d) && preg_match('/^(\d{4}):(\d{2}):(\d{2}) (\d{2}):(\d{2}):(\d{2})/', $d, $m) && (int)$m[1] > 1990) {
                $exifDate = "$m[1]-$m[2]-$m[3] $m[4]:$m[5]:$m[6]";
            }
        }
    }

    // Date priority: chosen by user > EXIF > file's modified time > now
    $taken = null;
    if (!empty($opt['taken_at'])) {
        $t = strtotime((string)$opt['taken_at']);
        if ($t) $taken = date('Y-m-d H:i:s', $t);
    }
    if (!$taken) $taken = $exifDate;
    if (!$taken && !empty($opt['last_modified']) && is_numeric($opt['last_modified'])) {
        $t = (int)floor(((float)$opt['last_modified']) / 1000);
        if ($t > 631152000 && $t <= time() + 86400) $taken = date('Y-m-d H:i:s', $t);
    }
    if (!$taken) $taken = now();

    // Derived sizes
    $thumbPath = upload_dir() . "/thumb/$base.jpg";
    if ($isVideo) {
        // The browser grabs a still frame from the video; it becomes the thumbnail and the cover picture.
        $pTmp = ($poster && ($poster['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($poster['tmp_name'])) ? $poster['tmp_name'] : null;
        $pMime = $pTmp ? (string)(new finfo(FILEINFO_MIME_TYPE))->file($pTmp) : '';
        if ($pTmp && $pMime === 'image/jpeg' && @getimagesize($pTmp)) {
            [$w, $h] = make_derivative($pTmp, 'image/jpeg', $thumbPath, 520, 80, 1);
            make_derivative($pTmp, 'image/jpeg', upload_dir() . "/medium/$base.jpg", 1800, 84, 1);
        } elseif (($ff = tempnam(sys_get_temp_dir(), 'lvf')) && ffmpeg_poster($orig, $ff . '.jpg')) {
            [$w, $h] = make_derivative($ff . '.jpg', 'image/jpeg', $thumbPath, 520, 80, 1);
            make_derivative($ff . '.jpg', 'image/jpeg', upload_dir() . "/medium/$base.jpg", 1800, 84, 1);
            @unlink($ff . '.jpg'); @unlink($ff);
        } else {
            if (!empty($ff)) { @unlink($ff . '.jpg'); @unlink($ff); }
            // No frame available: make a plain pink cover so the grid still looks right.
            [$w, $h] = [640, 480];
            if (function_exists('imagecreatetruecolor')) {
                $im = imagecreatetruecolor($w, $h);
                imagefill($im, 0, 0, imagecolorallocate($im, 249, 205, 220));
                imagejpeg($im, $thumbPath, 80);
                imagejpeg($im, upload_dir() . "/medium/$base.jpg", 80);
                imagedestroy($im);
            }
        }
    } else {
        [$w, $h] = make_derivative($orig, $mime, $thumbPath, 520, 80, $orient);
        if ($mime !== 'image/gif') { // animated GIFs are shown from the original
            make_derivative($orig, $mime, upload_dir() . "/medium/$base.jpg", 1800, 84, $orient);
        }
    }

    $unlock = null;
    if (!empty($opt['unlock_at'])) {
        $t = strtotime((string)$opt['unlock_at']);
        if ($t && $t > time()) $unlock = date('Y-m-d H:i:s', $t);
    }
    $album = !empty($opt['album_id']) ? (int)$opt['album_id'] : null;
    if ($album && !q('SELECT id FROM albums WHERE id = ?', [$album])->fetchColumn()) $album = null;

    q('INSERT INTO photos (file, ext, orig_name, mime, hash, width, height, bytes, caption, place, tags, taken_at, unlock_at, album_id, uploaded_by, created_at)
       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
        $base, $ext, str_cut((string)($file['name'] ?? ''), 250), $mime, $hash, $w, $h, (int)filesize($orig),
        str_cut(trim((string)($opt['caption'] ?? '')), 500),
        str_cut(trim((string)($opt['place'] ?? '')), 160),
        str_cut(trim((string)($opt['tags'] ?? '')), 300),
        $taken, $unlock, $album, $uid, now(),
    ]);
    return ['duplicate' => false, 'id' => (int)db()->lastInsertId()];
}

function delete_photo_files(array $row): void {
    foreach ([
        upload_dir() . '/original/' . $row['file'] . '.' . $row['ext'],
        upload_dir() . '/medium/' . $row['file'] . '.jpg',
        upload_dir() . '/thumb/' . $row['file'] . '.jpg',
    ] as $p) {
        if (is_file($p)) @unlink($p);
    }
}