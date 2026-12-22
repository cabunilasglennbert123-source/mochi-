<?php
/* WHAT THIS FILE DOES: Upload page: choose photos/videos, add captions, make a surprise. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/layout.php';

$me = require_login();
$partner = partner();
$albums = q('SELECT id, name FROM albums ORDER BY name')->fetchAll();
$preAlbum = (int)($_GET['album'] ?? 0);
$known = q("SELECT DISTINCT place FROM photos WHERE place <> '' ORDER BY place LIMIT 200")->fetchAll(PDO::FETCH_COLUMN);

page_head('Add photos & videos', 'upload');
?>
<div class="page-head">
  <div>
    <h1 class="display">Add photos &amp; videos</h1>
    <p class="muted">Pick as many as you like. Dates are read from each photo or video.</p>
  </div>
</div>

<div class="upload-layout">
  <section>
    <label class="drop" id="drop" for="fileInput">
      <?= icon('camera') ?>
      <strong>Tap to choose photos or videos</strong>
      <span class="muted">or drag them here · JPG, PNG, WEBP, GIF, MP4, MOV, WEBM</span>
      <input type="file" id="fileInput" accept="image/jpeg,image/png,image/webp,image/gif,image/*,video/mp4,video/quicktime,video/webm,video/*" multiple>
    </label>
    <p class="muted small drop-note" id="heicNote" hidden>iPhone photos in HEIC format are not supported by the server. In Settings → Camera → Formats, choose “Most Compatible”.</p>

    <div class="queue" id="queue" hidden>
      <div class="queue-head">
        <strong id="queueTitle">0 photos</strong>
        <button type="button" class="link" id="clearQueue">Clear</button>
      </div>
      <div class="queue-grid" id="queueGrid"></div>
    </div>
  </section>

  <aside class="card pad opts">
    <h2 class="h3">For this batch</h2>
    <label class="field"><span>Album</span>
      <div class="inline">
        <select id="optAlbum">
          <option value="">No album</option>
          <?php foreach ($albums as $a): ?><option value="<?= (int)$a['id'] ?>" <?= $preAlbum === (int)$a['id'] ? 'selected' : '' ?>><?= h($a['name']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-ghost" type="button" id="optNewAlbum"><?= icon('plus') ?> New</button>
      </div>
    </label>
    <label class="field"><span>Place</span>
      <input id="optPlace" list="placeList" maxlength="160" placeholder="Where was this?">
      <datalist id="placeList"><?php foreach ($known as $pl): ?><option value="<?= h($pl) ?>"><?php endforeach; ?></datalist>
    </label>
    <label class="field"><span>Caption <em>(optional, same for all)</em></span>
      <input id="optCaption" maxlength="500" placeholder="Our first dinner out">
    </label>
    <label class="field"><span>Tags <em>(optional)</em></span>
      <input id="optTags" maxlength="300" placeholder="birthday, beach, sunset">
    </label>
    <label class="field"><span>Date taken <em>(leave empty to use each photo’s own date)</em></span>
      <input id="optDate" type="date" max="<?= date('Y-m-d') ?>">
    </label>
    <?php if ($partner): ?>
    <div class="surprise">
      <label class="seal-toggle"><input type="checkbox" id="optSealOn"><span><?= icon('gift') ?> Make it a surprise for <?= h($partner['display_name']) ?></span></label>
      <input type="datetime-local" id="optSealAt" hidden>
      <p class="muted small" id="optSealHint" hidden>These photos stay hidden from <?= h($partner['display_name']) ?> until then. You can still see them.</p>
    </div>
    <?php endif; ?>
    <button class="btn btn-primary btn-block" id="startBtn" type="button" disabled><?= icon('heart', 'filled') ?> Upload</button>
    <p class="muted small" id="uploadHint">Choose some photos to begin.</p>
  </aside>
</div>

<div class="done card pad" id="done" hidden>
  <?= icon('heart', 'filled') ?>
  <h2 class="h2" id="doneTitle">All saved</h2>
  <p class="muted" id="doneText"></p>
  <div class="inline">
    <a class="btn btn-primary" href="gallery.php">See photos</a>
    <button class="btn btn-ghost" type="button" id="moreBtn2">Add more</button>
  </div>
</div>
<script>window.UPLOAD = { maxBytes: <?= (int)max_upload_bytes() ?> };</script>
<?php page_foot(['upload.js']);
