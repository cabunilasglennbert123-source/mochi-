<?php
/* WHAT THIS FILE DOES: Places page: groups photos by the place they were taken. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/layout.php';

$me = require_login();
$places = q("SELECT p.place, COUNT(*) AS cnt, MAX(p.id) AS cover, MIN(p.taken_at) AS first_at, MAX(p.taken_at) AS last_at
    FROM photos p WHERE p.place <> '' AND " . vis('p') . ' GROUP BY p.place ORDER BY cnt DESC, p.place', base_params())->fetchAll();

page_head('Places', 'places');
?>
<div class="page-head">
  <div>
    <h1 class="display">Places</h1>
    <p class="muted"><?= $places ? plural(count($places), 'place') . ' you have been together' : 'Where your photos were taken' ?></p>
  </div>
</div>

<?php if ($places): ?>
<ul class="place-list">
  <?php foreach ($places as $p): ?>
  <li>
    <a class="place" href="gallery.php?place=<?= urlencode($p['place']) ?>">
      <span class="place-img"><img loading="lazy" src="media.php?id=<?= (int)$p['cover'] ?>&amp;s=thumb" alt=""></span>
      <span class="place-body">
        <strong><?= h($p['place']) ?></strong>
        <span class="muted"><?= plural((int)$p['cnt'], 'photo') ?> · <?php
            $a = date('M Y', strtotime($p['first_at'])); $b = date('M Y', strtotime($p['last_at']));
            echo h($a === $b ? $a : $a . ' – ' . $b); ?></span>
      </span>
    </a>
    <a class="icon-btn map-link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode($p['place']) ?>" aria-label="Open <?= h($p['place']) ?> in Maps"><?= icon('pin') ?></a>
  </li>
  <?php endforeach; ?>
</ul>
<?php else: ?>
<div class="empty card pad">
  <?= icon('pin') ?>
  <h3 class="h3">No places yet</h3>
  <p class="muted">Add a place when you upload a photo, or edit a photo and fill in “Place”. They will be collected here.</p>
  <a class="btn btn-primary" href="upload.php"><?= icon('plus') ?> Add photos</a>
</div>
<?php endif; ?>
<?php page_foot([]);
