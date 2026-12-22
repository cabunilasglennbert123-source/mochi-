<?php
/* WHAT THIS FILE DOES: Photos page: the timeline of all photos and videos, with search and filters. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/layout.php';

$me = require_login();
$albumId = (int)($_GET['album'] ?? 0);
$album = $albumId ? q('SELECT * FROM albums WHERE id = ?', [$albumId])->fetch() : null;
if ($albumId && !$album) redirect('albums.php');

$albums = q('SELECT id, name FROM albums ORDER BY name')->fetchAll();
$places = q("SELECT p.place, COUNT(*) c FROM photos p WHERE p.place <> '' AND " . vis('p') . ' GROUP BY p.place ORDER BY p.place', base_params())->fetchAll();

$fav = !empty($_GET['fav']);
$both = !empty($_GET['both']);
$place = (string)($_GET['place'] ?? '');
$q = (string)($_GET['q'] ?? '');
$month = (string)($_GET['month'] ?? '');

$title = $album ? $album['name'] : ($both ? 'Loved by both' : ($fav ? 'Your hearts' : 'Photos'));
page_head($title, 'photos');
?>
<div class="page-head">
  <div>
    <h1 class="display"><?= h($title) ?></h1>
    <p class="muted" id="countLine">Loading…</p>
  </div>
  <div class="page-actions">
    <?php if ($album): ?>
      <a class="btn btn-ghost" href="slideshow.php?album=<?= (int)$album['id'] ?>"><?= icon('play') ?> <span class="hide-sm">Slideshow</span></a>
      <button class="btn btn-ghost" id="albumMenu" type="button" aria-label="Album options"><?= icon('edit') ?> <span class="hide-sm">Edit</span></button>
    <?php else: ?>
      <a class="btn btn-ghost" href="slideshow.php<?= $fav ? '?src=favorites' : '' ?>"><?= icon('play') ?> <span class="hide-sm">Slideshow</span></a>
    <?php endif; ?>
    <a class="btn btn-primary" href="upload.php<?= $album ? '?album=' . (int)$album['id'] : '' ?>"><?= icon('plus') ?> <span class="hide-sm">Add</span></a>
  </div>
</div>

<div class="toolbar">
  <label class="search">
    <?= icon('search') ?>
    <input type="search" id="q" placeholder="Search captions, places, dates…" value="<?= h($q) ?>" enterkeyhint="search" autocomplete="off">
  </label>
  <div class="seg" role="group" aria-label="Show">
    <button type="button" data-f="all" class="<?= (!$fav && !$both) ? 'on' : '' ?>">All</button>
    <button type="button" data-f="fav" class="<?= $fav ? 'on' : '' ?>"><?= icon('heart', 'filled') ?> Mine</button>
    <button type="button" data-f="both" class="<?= $both ? 'on' : '' ?>"><?= icon('heart', 'filled') ?><?= icon('heart', 'filled') ?> Both</button>
  </div>
  <?php if (!$album): ?>
  <select id="albumSel" aria-label="Album">
    <option value="">All albums</option>
    <?php foreach ($albums as $a): ?><option value="<?= (int)$a['id'] ?>"><?= h($a['name']) ?></option><?php endforeach; ?>
  </select>
  <?php endif; ?>
  <select id="placeSel" aria-label="Place">
    <option value="">Anywhere</option>
    <?php foreach ($places as $p): ?><option value="<?= h($p['place']) ?>" <?= $p['place'] === $place ? 'selected' : '' ?>><?= h($p['place']) ?> (<?= (int)$p['c'] ?>)</option><?php endforeach; ?>
  </select>
  <div class="tool-btns">
    <button type="button" class="icon-btn" id="densityBtn" aria-label="Change photo size"><?= icon('photos') ?></button>
    <button type="button" class="icon-btn" id="selectBtn" aria-label="Select photos"><?= icon('select') ?></button>
  </div>
</div>

<div id="timeline" class="timeline" aria-live="polite"></div>
<div id="sentinel" class="sentinel" aria-hidden="true"></div>
<div id="emptyState" class="empty card pad" hidden>
  <?= icon('photos') ?>
  <h3 class="h3" id="emptyTitle">No photos here</h3>
  <p class="muted" id="emptyText">Try a different search, or add some photos.</p>
  <a class="btn btn-primary" href="upload.php<?= $album ? '?album=' . (int)$album['id'] : '' ?>"><?= icon('plus') ?> Add photos</a>
</div>

<div class="selbar" id="selbar" hidden>
  <span id="selCount">0 selected</span>
  <div class="selbar-btns">
    <button type="button" class="icon-btn" id="selFav" aria-label="Heart selected"><?= icon('heart') ?></button>
    <button type="button" class="icon-btn" id="selAlbum" aria-label="Move to album"><?= icon('folder') ?></button>
    <button type="button" class="icon-btn danger" id="selDel" aria-label="Delete selected"><?= icon('trash') ?></button>
    <button type="button" class="btn btn-ghost" id="selCancel">Done</button>
  </div>
</div>

<script>
window.GALLERY = {
  album: <?= $albumId ?: 'null' ?>,
  albumName: <?= json_encode($album['name'] ?? '', JSON_UNESCAPED_UNICODE) ?>,
  fav: <?= $fav ? 'true' : 'false' ?>,
  both: <?= $both ? 'true' : 'false' ?>,
  place: <?= json_encode($place, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
  month: <?= json_encode($month) ?>,
  albums: <?= json_encode($albums, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>
};
</script>
<?php page_foot(['viewer.js', 'gallery.js']);
