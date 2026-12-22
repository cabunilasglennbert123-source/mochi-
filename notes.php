<?php
/* WHAT THIS FILE DOES: Love notes page: write notes, seal one to open on a date, read your partner's. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/layout.php';

$me = require_login();
$partner = partner();
$uid = (int)$me['id'];
$bp = base_params();

$sql = "SELECT n.id, n.user_id, n.photo_id, n.unlock_at, n.created_at,
        CASE WHEN (n.unlock_at IS NULL OR n.unlock_at <= :now OR n.user_id = :me) THEN n.body ELSE NULL END AS body
        FROM notes n
        WHERE (n.photo_id IS NULL OR EXISTS (SELECT 1 FROM photos p WHERE p.id = n.photo_id AND " . vis('p') . "))
        ORDER BY COALESCE(n.unlock_at, n.created_at) DESC, n.id DESC LIMIT 150";
$all = q($sql, $bp)->fetchAll();

$sealed = []; $feed = [];
foreach ($all as $n) {
    if ($n['unlock_at'] && $n['unlock_at'] > now()) $sealed[] = $n; else $feed[] = $n;
}
$sealed = array_reverse($sealed); // soonest first

function note_bubble(array $n, int $uid, bool $isSealed): void {
    $mine = (int)$n['user_id'] === $uid;
    $locked = $isSealed && !$mine;
    $when = $n['unlock_at'] && !$isSealed ? $n['unlock_at'] : $n['created_at'];
    ?>
    <article class="note <?= $mine ? 'mine' : 'theirs' ?><?= $locked ? ' sealed' : '' ?>" id="n<?= (int)$n['id'] ?>">
      <?php if ($locked): ?>
        <div class="seal"><?= icon('gift') ?></div>
        <div class="note-body">
          <strong>A note is sealed for you</strong>
          <span class="muted">Opens <?= h(date('M j, Y · g:i a', strtotime($n['unlock_at']))) ?></span>
          <span class="countdown" data-ts="<?= (int)strtotime($n['unlock_at']) ?>"></span>
        </div>
      <?php else: ?>
        <div class="note-body">
          <?php if ($n['photo_id']): ?>
            <a class="note-photo" href="gallery.php?open=<?= (int)$n['photo_id'] ?>"><img loading="lazy" src="media.php?id=<?= (int)$n['photo_id'] ?>&amp;s=thumb" alt="Photo this note is about"></a>
          <?php endif; ?>
          <p><?= nl2br(h($n['body'])) ?></p>
          <footer>
            <span class="muted small">
              <?php if ($isSealed && $mine): ?><?= icon('lock') ?> Sealed until <?= h(date('M j, g:i a', strtotime($n['unlock_at']))) ?> ·<?php endif; ?>
              <?= h(date('M j, Y · g:i a', strtotime($when))) ?>
            </span>
            <?php if ($mine): ?><button type="button" class="link-quiet" data-del="<?= (int)$n['id'] ?>" aria-label="Delete this note"><?= icon('trash') ?></button><?php endif; ?>
          </footer>
        </div>
      <?php endif; ?>
    </article>
    <?php
}

page_head('Love notes', 'notes');
?>
<div class="page-head">
  <div>
    <h1 class="display">Love notes</h1>
    <p class="muted">Short messages for the two of you. Seal one to open on a special day.</p>
  </div>
</div>

<form class="card pad compose" id="composeForm">
  <label class="field">
    <span class="sr">Write a note to <?= h($partner['display_name'] ?? 'her') ?></span>
    <textarea id="noteBody" rows="3" maxlength="4000" placeholder="Write something for <?= h($partner['display_name'] ?? 'her') ?>…" required></textarea>
  </label>
  <div class="compose-row">
    <label class="seal-toggle">
      <input type="checkbox" id="sealOn">
      <span><?= icon('gift') ?> Seal it until…</span>
    </label>
    <input type="datetime-local" id="sealAt" hidden>
    <button class="btn btn-primary" type="submit"><?= icon('send') ?> Send note</button>
  </div>
  <p class="muted small" id="sealHint" hidden><?= h($partner['display_name'] ?? 'She') ?> will see a sealed envelope and a countdown. The words stay hidden until then.</p>
</form>

<?php if ($sealed): ?>
<section class="block">
  <div class="block-head"><h2 class="h2">Coming up</h2></div>
  <div class="notes"><?php foreach ($sealed as $n) note_bubble($n, $uid, true); ?></div>
</section>
<?php endif; ?>

<section class="block">
  <div class="block-head"><h2 class="h2">Notes</h2></div>
  <?php if ($feed): ?>
  <div class="notes"><?php foreach ($feed as $n) note_bubble($n, $uid, false); ?></div>
  <?php else: ?>
  <div class="empty card pad">
    <?= icon('mail') ?>
    <h3 class="h3">No notes yet</h3>
    <p class="muted">Write the first one. It can be one line.</p>
  </div>
  <?php endif; ?>
</section>
<?php page_foot(['notes.js']);
