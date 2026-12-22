<?php
/* WHAT THIS FILE DOES: Albums page: lists albums and shows the photos inside one album. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/layout.php';

$me = require_login();
$bp = base_params();
$albums = q("SELECT a.id, a.name,
    (SELECT COUNT(*) FROM photos p WHERE p.album_id = a.id AND " . vis('p') . ") AS cnt,
    (SELECT p.id FROM photos p WHERE p.album_id = a.id AND " . vis('p') . " ORDER BY (p.id = a.cover_photo_id) DESC, p.taken_at DESC LIMIT 1) AS cover,
    (SELECT MIN(p.taken_at) FROM photos p WHERE p.album_id = a.id AND " . vis('p') . ") AS first_at,
    (SELECT MAX(p.taken_at) FROM photos p WHERE p.album_id = a.id AND " . vis('p') . ") AS last_at
    FROM albums a ORDER BY COALESCE((SELECT MAX(p.taken_at) FROM photos p WHERE p.album_id = a.id), a.created_at) DESC", $bp)->fetchAll();
$loose = (int)q('SELECT COUNT(*) FROM photos p WHERE p.album_id IS NULL AND ' . vis('p'), $bp)->fetchColumn();

page_head('Albums', 'albums');
?>
<div class="page-head">
  <div>
    <h1 class="display">Albums</h1>
    <p class="muted">Trips, birthdays, dates, quiet Sundays.</p>
  </div>
  <div class="page-actions">
    <button class="btn btn-primary" id="newAlbum" type="button"><?= icon('plus') ?> New album</button>
  </div>
</div>

<div class="album-grid">
  <?php foreach ($albums as $a): ?>
  <a class="album" href="gallery.php?album=<?= (int)$a['id'] ?>">
    <span class="album-cover">
      <?php if ($a['cover']): ?><img loading="lazy" src="media.php?id=<?= (int)$a['cover'] ?>&amp;s=thumb" alt=""><?php else: ?><?= icon('folder') ?><?php endif; ?>
    </span>
    <span class="album-name"><?= h($a['name']) ?></span>
    <span class="album-meta muted">
      <?= plural((int)$a['cnt'], 'photo') ?>
      <?php if ($a['first_at']):
          $y1 = date('M Y', strtotime($a['first_at'])); $y2 = date('M Y', strtotime($a['last_at'])); ?>
        · <?= h($y1 === $y2 ? $y1 : $y1 . ' – ' . $y2) ?>
      <?php endif; ?>
    </span>
  </a>
  <?php endforeach; ?>
  <?php if ($loose > 0): ?>
  <a class="album album-loose" href="gallery.php">
    <span class="album-cover"><?= icon('photos') ?></span>
    <span class="album-name">Not in an album</span>
    <span class="album-meta muted"><?= plural($loose, 'photo') ?></span>
  </a>
  <?php endif; ?>
</div>

<?php if (!$albums): ?>
<div class="empty card pad">
  <?= icon('folder') ?>
  <h3 class="h3">No albums yet</h3>
  <p class="muted">Make one for your first trip, an anniversary, or just “us”.</p>
</div>
<?php endif; ?>
<?php page_foot(['albums.js']);
