<?php
/* WHAT THIS FILE DOES: Behind-the-scenes requests. The JavaScript calls this to heart photos, save captions, create albums, send notes, and so on. It returns data, not a page. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';

$me = require_login(true);
$uid = (int)$me['id'];
$action = (string)($_GET['action'] ?? '');
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';

header('Cache-Control: private, no-cache');

/* ---- input ---- */
$in = [];
if ($isPost) {
    $ct = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($ct, 'application/json') !== false) {
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
    } else {
        $in = $_POST;
        // Body bigger than post_max_size arrives empty
        if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            json_out(['error' => 'This photo is bigger than the server allows (limit ' . ini_get('post_max_size') . ').'], 413);
        }
    }
    check_csrf();
}

function need_int($v): int {
    $n = (int)$v;
    if ($n <= 0) json_out(['error' => 'Missing id.'], 400);
    return $n;
}
function clean_ids($v): array {
    return is_array($v) ? array_values(array_unique(array_filter(array_map('intval', $v)))) : [];
}
function date_or_null($v): ?string {
    if (!$v) return null;
    $t = strtotime((string)$v);
    return $t ? date('Y-m-d H:i:s', $t) : null;
}
function photo_or_404(int $id): array {
    $r = q('SELECT * FROM photos p WHERE p.id = :id AND ' . vis('p'), [':id' => $id] + base_params())->fetch();
    if (!$r) json_out(['error' => 'Photo not found.'], 404);
    return $r;
}

try {
    switch ($action) {

    case 'csrf':
        json_out(['csrf' => csrf_token()]);

    /* ------------------------------ reading ------------------------------ */
    case 'photos': {
        $f = [
            'album' => $_GET['album'] ?? null, 'fav' => $_GET['fav'] ?? null, 'both' => $_GET['both'] ?? null,
            'q' => $_GET['q'] ?? '', 'place' => $_GET['place'] ?? '', 'month' => $_GET['month'] ?? '',
            'offset' => $_GET['offset'] ?? 0, 'limit' => $_GET['limit'] ?? 80, 'order' => $_GET['order'] ?? 'desc',
        ];
        $limit = max(1, min(600, (int)$f['limit']));
        $f['limit'] = $limit + 1;
        $rows = fetch_photos($f);
        $more = count($rows) > $limit;
        if ($more) array_pop($rows);
        json_out(['photos' => $rows, 'more' => $more]);
    }

    case 'photo': {
        $id = need_int($_GET['id'] ?? 0);
        $rows = fetch_photos(['ids' => [$id], 'limit' => 1]);
        if (!$rows) json_out(['error' => 'Photo not found.'], 404);
        $notes = q('SELECT n.id, n.user_id, n.body, n.unlock_at, n.created_at FROM notes n
                    WHERE n.photo_id = :pid AND (n.unlock_at IS NULL OR n.unlock_at <= :now OR n.user_id = :me)
                    ORDER BY n.created_at ASC', [':pid' => $id] + base_params())->fetchAll();
        foreach ($notes as &$n) {
            $n['id'] = (int)$n['id'];
            $n['user_id'] = (int)$n['user_id'];
            $n['name'] = user_name($n['user_id']);
            $n['mine'] = $n['user_id'] === $uid;
            $n['sealed'] = $n['unlock_at'] && $n['unlock_at'] > now();
        }
        unset($n);
        $favBy = q('SELECT user_id FROM favorites WHERE photo_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
        $p = $rows[0];
        $p['by_name'] = user_name($p['by']);
        $p['fav_by'] = array_map('intval', $favBy);
        json_out(['photo' => $p, 'notes' => $notes]);
    }

    case 'albums': {
        $sql = "SELECT a.id, a.name, a.cover_photo_id,
                  (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id AND " . vis('p') . ") AS cnt,
                  (SELECT p.id FROM photos p WHERE p.album_id = a.id AND " . vis('p') . "
                     ORDER BY (p.id = a.cover_photo_id) DESC, p.taken_at DESC LIMIT 1) AS cover
                FROM albums a ORDER BY a.name";
        $rows = q($sql, base_params())->fetchAll();
        foreach ($rows as &$r) { $r['id'] = (int)$r['id']; $r['cnt'] = (int)$r['cnt']; $r['cover'] = $r['cover'] ? (int)$r['cover'] : null; unset($r['cover_photo_id']); }
        json_out(['albums' => $rows]);
    }

    case 'places': {
        $rows = q("SELECT p.place, COUNT(*) AS cnt, MAX(p.id) AS cover FROM photos p
                   WHERE p.place <> '' AND " . vis('p') . " GROUP BY p.place ORDER BY cnt DESC, p.place", base_params())->fetchAll();
        json_out(['places' => $rows]);
    }

    /* ------------------------------ photo actions ------------------------------ */
    case 'set_fav': {
        $id = need_int($in['id'] ?? 0);
        photo_or_404($id);
        if (!empty($in['value'])) q('INSERT IGNORE INTO favorites (user_id, photo_id, created_at) VALUES (?,?,?)', [$uid, $id, now()]);
        else q('DELETE FROM favorites WHERE user_id = ? AND photo_id = ?', [$uid, $id]);
        $n = (int)q('SELECT COUNT(*) FROM favorites WHERE photo_id = ?', [$id])->fetchColumn();
        json_out(['ok' => true, 'fav' => !empty($in['value']), 'favs' => $n]);
    }

    case 'fav_photos': {
        foreach (clean_ids($in['ids'] ?? []) as $id) {
            if (!q('SELECT 1 FROM photos p WHERE p.id = :id AND ' . vis('p'), [':id' => $id] + base_params())->fetchColumn()) continue;
            if (!empty($in['value'])) q('INSERT IGNORE INTO favorites (user_id, photo_id, created_at) VALUES (?,?,?)', [$uid, $id, now()]);
            else q('DELETE FROM favorites WHERE user_id = ? AND photo_id = ?', [$uid, $id]);
        }
        json_out(['ok' => true]);
    }

    case 'update_photo': {
        $id = need_int($in['id'] ?? 0);
        $row = photo_or_404($id);
        $set = []; $p = [];
        foreach (['caption' => 500, 'place' => 160, 'tags' => 300] as $k => $len) {
            if (array_key_exists($k, $in)) { $set[] = "$k = ?"; $p[] = str_cut(trim((string)$in[$k]), $len); }
        }
        if (!empty($in['taken_at'])) { $d = date_or_null($in['taken_at']); if ($d) { $set[] = 'taken_at = ?'; $p[] = $d; } }
        if (array_key_exists('album_id', $in)) {
            $a = (int)$in['album_id'];
            if ($a && !q('SELECT 1 FROM albums WHERE id = ?', [$a])->fetchColumn()) json_out(['error' => 'Album not found.'], 404);
            $set[] = 'album_id = ?'; $p[] = $a ?: null;
        }
        if (array_key_exists('unlock_at', $in) && (int)$row['uploaded_by'] === $uid) {
            $d = date_or_null($in['unlock_at']);
            $set[] = 'unlock_at = ?'; $p[] = ($d && $d > now()) ? $d : null;
        }
        if ($set) { $p[] = $id; q('UPDATE photos SET ' . implode(', ', $set) . ' WHERE id = ?', $p); }
        $rows = fetch_photos(['ids' => [$id], 'limit' => 1]);
        json_out(['ok' => true, 'photo' => $rows[0] ?? null]);
    }

    case 'move_photos': {
        $ids = clean_ids($in['ids'] ?? []);
        $a = (int)($in['album_id'] ?? 0);
        if ($a && !q('SELECT 1 FROM albums WHERE id = ?', [$a])->fetchColumn()) json_out(['error' => 'Album not found.'], 404);
        foreach ($ids as $id) q('UPDATE photos p SET album_id = :a WHERE p.id = :id AND ' . vis('p'), [':a' => $a ?: null, ':id' => $id] + base_params());
        json_out(['ok' => true]);
    }

    case 'delete_photos': {
        $n = 0;
        foreach (clean_ids($in['ids'] ?? []) as $id) {
            $row = q('SELECT * FROM photos p WHERE p.id = :id AND ' . vis('p'), [':id' => $id] + base_params())->fetch();
            if (!$row) continue;
            delete_photo_files($row);
            q('DELETE FROM favorites WHERE photo_id = ?', [$id]);
            q('DELETE FROM notes WHERE photo_id = ?', [$id]);
            q('UPDATE albums SET cover_photo_id = NULL WHERE cover_photo_id = ?', [$id]);
            q('DELETE FROM photos WHERE id = ?', [$id]);
            $n++;
        }
        json_out(['ok' => true, 'deleted' => $n]);
    }

    /* ------------------------------ notes ------------------------------ */
    case 'add_note': {
        $body = trim((string)($in['body'] ?? ''));
        if ($body === '') json_out(['error' => 'Write something first.'], 400);
        $pid = !empty($in['photo_id']) ? (int)$in['photo_id'] : null;
        if ($pid) photo_or_404($pid);
        $unlock = date_or_null($in['unlock_at'] ?? null);
        if ($unlock && $unlock <= now()) $unlock = null;
        q('INSERT INTO notes (photo_id, user_id, body, unlock_at, created_at) VALUES (?,?,?,?,?)',
            [$pid, $uid, str_cut($body, 4000), $unlock, now()]);
        json_out(['ok' => true, 'id' => (int)db()->lastInsertId()]);
    }

    case 'delete_note': {
        $id = need_int($in['id'] ?? 0);
        q('DELETE FROM notes WHERE id = ? AND user_id = ?', [$id, $uid]);
        json_out(['ok' => true]);
    }

    /* ------------------------------ albums ------------------------------ */
    case 'create_album': {
        $name = str_cut(trim((string)($in['name'] ?? '')), 120);
        if ($name === '') json_out(['error' => 'Give the album a name.'], 400);
        q('INSERT INTO albums (name, created_by, created_at) VALUES (?,?,?)', [$name, $uid, now()]);
        json_out(['ok' => true, 'album' => ['id' => (int)db()->lastInsertId(), 'name' => $name, 'cnt' => 0, 'cover' => null]]);
    }

    case 'rename_album': {
        $id = need_int($in['id'] ?? 0);
        $name = str_cut(trim((string)($in['name'] ?? '')), 120);
        if ($name === '') json_out(['error' => 'Give the album a name.'], 400);
        q('UPDATE albums SET name = ? WHERE id = ?', [$name, $id]);
        json_out(['ok' => true]);
    }

    case 'delete_album': {
        $id = need_int($in['id'] ?? 0);
        q('UPDATE photos SET album_id = NULL WHERE album_id = ?', [$id]);
        q('DELETE FROM albums WHERE id = ?', [$id]);
        json_out(['ok' => true]);
    }

    case 'set_cover': {
        $aid = need_int($in['album_id'] ?? 0);
        $pid = need_int($in['photo_id'] ?? 0);
        photo_or_404($pid);
        q('UPDATE albums SET cover_photo_id = ? WHERE id = ?', [$pid, $aid]);
        json_out(['ok' => true]);
    }

    /* ------------------------------ upload ------------------------------ */
    case 'upload': {
        if (!$isPost) json_out(['error' => 'POST only.'], 405);
        if (empty($_FILES['file'])) json_out(['error' => 'No file received.'], 400);
        @set_time_limit(900);
        try {
            $res = process_upload($_FILES['file'], $in, $uid, $_FILES['poster'] ?? null);
        } catch (RuntimeException $e) {
            json_out(['error' => $e->getMessage()], 400);
        }
        if ($res['duplicate']) json_out(['ok' => true, 'duplicate' => true, 'id' => $res['id']]);
        $rows = fetch_photos(['ids' => [$res['id']], 'limit' => 1]);
        json_out(['ok' => true, 'duplicate' => false, 'photo' => $rows[0] ?? null]);
    }

    default:
        json_out(['error' => 'Unknown action.'], 404);
    }
} catch (PDOException $e) {
    json_out(['error' => 'Database problem. Check includes/config.php.'], 500);
}
