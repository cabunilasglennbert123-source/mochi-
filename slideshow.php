<?php
/* WHAT THIS FILE DOES: Slideshow page: choose an album and music, then play photos full screen. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/layout.php';

$me = require_login();
$albums = q('SELECT id, name FROM albums ORDER BY name')->fetchAll();
$srcParam = (string)($_GET['src'] ?? '');
$albumParam = (int)($_GET['album'] ?? 0);
$title = setting('couple_title', 'Our Story');

page_head('Slideshow', 'slideshow', ['bare' => true, 'body' => 'show-body']);
?>
<div class="show" id="show" data-state="setup">

  <section class="show-setup" id="setup">
    <a class="show-close" href="gallery.php" aria-label="Back to photos"><?= icon('x') ?></a>
    <div class="print print-sm" aria-hidden="true"><div class="print-photo"><?= icon('play') ?></div><div class="print-cap"><?= h($title) ?></div></div>
    <h1 class="display">Slideshow</h1>
    <p class="muted">Best on a big screen, with music, on a quiet evening.</p>

    <label class="field"><span>Photos</span>
      <select id="srcSel">
        <option value="all" <?= $srcParam === '' && !$albumParam ? 'selected' : '' ?>>Everything</option>
        <option value="favorites" <?= $srcParam === 'favorites' ? 'selected' : '' ?>>My hearts</option>
        <option value="both" <?= $srcParam === 'both' ? 'selected' : '' ?>>Loved by both</option>
        <?php foreach ($albums as $a): ?><option value="album:<?= (int)$a['id'] ?>" <?= $albumParam === (int)$a['id'] ? 'selected' : '' ?>>Album · <?= h($a['name']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <div class="two">
      <label class="field"><span>Seconds per photo</span>
        <select id="secSel"><option>4</option><option selected>6</option><option>8</option><option>12</option></select>
      </label>
      <label class="field"><span>Order</span>
        <select id="orderSel"><option value="shuffle" selected>Shuffled</option><option value="new">Newest first</option><option value="old">Oldest first</option></select>
      </label>
    </div>
    <label class="field"><span>Music <em>(from this device)</em></span>
      <input type="file" id="musicFile" accept="audio/*">
    </label>
    <button class="btn btn-primary btn-block" id="goBtn" type="button"><?= icon('play') ?> Start</button>
    <p class="muted small" id="setupMsg"></p>
  </section>

  <section class="show-stage" id="stage" hidden aria-live="off">
    <div class="layer" id="layerA"></div>
    <div class="layer" id="layerB"></div>
    <div class="show-cap" id="showCap"></div>
    <div class="show-progress"><i id="showBar"></i></div>
    <div class="show-ctl" id="showCtl">
      <button type="button" class="icon-btn" id="sPrev" aria-label="Previous"><?= icon('left') ?></button>
      <button type="button" class="icon-btn big" id="sPlay" aria-label="Pause"><?= icon('pause') ?></button>
      <button type="button" class="icon-btn" id="sNext" aria-label="Next"><?= icon('right') ?></button>
      <button type="button" class="icon-btn" id="sMusic" aria-label="Music on or off"><?= icon('music') ?></button>
      <button type="button" class="icon-btn" id="sFull" aria-label="Full screen"><?= icon('expand') ?></button>
      <button type="button" class="icon-btn" id="sExit" aria-label="Close slideshow"><?= icon('x') ?></button>
    </div>
  </section>
  <audio id="audio" loop></audio>
</div>
<script>window.SHOW = { src: <?= json_encode($albumParam ? 'album:' . $albumParam : '') ?> };</script>
<?php page_foot(['slideshow.js'], ['bare' => true]);
