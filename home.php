<?php
/* WHAT THIS FILE DOES: Home page: today's memory, days together, next anniversary, latest note. */
declare(strict_types=1);
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/images.php';
require __DIR__ . '/includes/layout.php';

$me = require_login();
$partner = partner();
$uid = (int)$me['id'];
$bp = base_params();

/* ---- memory of the day (same photo all day, changes tomorrow) ---- */
$memory = null;
$row = q(PHOTO_SELECT . ' WHERE ' . vis('p') . ' ORDER BY MD5(CONCAT(p.id, :seed)) LIMIT 1', $bp + [':seed' => date('Y-m-d')])->fetch();
if ($row) $memory = fmt_photo($row);

/* ---- photo of the month: photos taken or added this month play in the hero circle ---- */
$monthStart = date('Y-m-01');
$slideSql = PHOTO_SELECT . ' WHERE ' . vis('p') . " AND p.mime NOT LIKE 'video/%'
    AND ((p.taken_at >= :ms1 AND p.taken_at < :me1) OR (p.created_at >= :ms2 AND p.created_at < :me2))
    ORDER BY MD5(CONCAT(p.id, :seed)) LIMIT 12";
$loadMonth = function (string $start) use ($slideSql, $bp): array {
    $end = date('Y-m-01', strtotime($start . ' +1 month'));
    return array_map('fmt_photo', q($slideSql, $bp + [':ms1' => $start, ':me1' => $end, ':ms2' => $start, ':me2' => $end, ':seed' => $start])->fetchAll());
};
$slides = $loadMonth($monthStart);
if (!$slides) {
    /* nothing yet this month: use the latest month that has photos */
    $last = q('SELECT MAX(GREATEST(COALESCE(p.taken_at, p.created_at), p.created_at)) FROM photos p WHERE ' . vis('p') . " AND p.mime NOT LIKE 'video/%'", $bp)->fetchColumn();
    if ($last) { $monthStart = date('Y-m-01', strtotime((string)$last)); $slides = $loadMonth($monthStart); }
}
$monthLabel = date('F Y', strtotime($monthStart));
if ($slides) $memory = $slides[0];

/* ---- on this day ---- */
$onThisDay = array_map('fmt_photo', q(
    PHOTO_SELECT . ' WHERE ' . vis('p') . " AND DATE_FORMAT(p.taken_at, '%m-%d') = :md AND YEAR(p.taken_at) < :yr ORDER BY p.taken_at DESC LIMIT 12",
    $bp + [':md' => date('m-d'), ':yr' => (int)date('Y')]
)->fetchAll());

/* ---- recent ---- */
$recent = fetch_photos(['limit' => 14]);

/* ---- numbers ---- */
$total = count_photos();
$albumCount = (int)db()->query('SELECT COUNT(*) FROM albums')->fetchColumn();
$favCount = (int)q('SELECT COUNT(*) FROM favorites f JOIN photos p ON p.id = f.photo_id WHERE f.user_id = :me AND ' . vis('p'), $bp)->fetchColumn();
$bothCount = (int)q('SELECT COUNT(*) FROM photos p WHERE ' . vis('p') . ' AND (SELECT COUNT(*) FROM favorites f WHERE f.photo_id = p.id) >= 2', $bp)->fetchColumn();

/* ---- surprises from partner ---- */
$surprise = null; $unlocked = null; $lastNote = null;
if ($partner) {
    $pid = (int)$partner['id'];
    $lp = q('SELECT COUNT(*) c, MIN(unlock_at) u FROM photos WHERE uploaded_by = ? AND unlock_at > ?', [$pid, now()])->fetch();
    $ln = q('SELECT COUNT(*) c, MIN(unlock_at) u FROM notes WHERE user_id = ? AND unlock_at > ?', [$pid, now()])->fetch();
    $cnt = (int)$lp['c'] + (int)$ln['c'];
    if ($cnt > 0) {
        $soon = min(array_filter([$lp['u'], $ln['u']]));
        $surprise = ['count' => $cnt, 'next' => $soon];
    }
    $since = date('Y-m-d H:i:s', time() - 3 * 86400);
    $up = (int)q('SELECT COUNT(*) FROM photos WHERE uploaded_by = ? AND unlock_at > ? AND unlock_at <= ?', [$pid, $since, now()])->fetchColumn();
    $un = (int)q('SELECT COUNT(*) FROM notes WHERE user_id = ? AND unlock_at > ? AND unlock_at <= ?', [$pid, $since, now()])->fetchColumn();
    if ($up + $un > 0) $unlocked = ['photos' => $up, 'notes' => $un];
    $lastNote = q('SELECT * FROM notes WHERE user_id = ? AND photo_id IS NULL AND (unlock_at IS NULL OR unlock_at <= ?) ORDER BY COALESCE(unlock_at, created_at) DESC LIMIT 1', [$pid, now()])->fetch() ?: null;
}

$t = together_info();
$hour = (int)date('G');
$greet = $hour < 5 ? 'Still up' : ($hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening'));

$jsPhotos = [];
foreach (array_merge($slides, $memory ? [$memory] : [], $onThisDay, $recent) as $p) $jsPhotos[$p['id']] = $p;
$jsPhotos = array_values($jsPhotos);
$jsSlides = array_map(function ($p) {
    return [
        'id' => $p['id'],
        'cap' => $p['caption'] ?: ($p['place'] ?: ''),
        'date' => date('F j, Y', strtotime($p['taken'])),
    ];
}, $slides);

function memory_age(string $taken): string {
    $y = (int)date('Y') - (int)substr($taken, 0, 4);
    if ($y >= 1) return plural($y, 'year') . ' ago';
    $d = (int)floor((time() - strtotime($taken)) / 86400);
    if ($d < 1) return 'today';
    if ($d < 31) return plural($d, 'day') . ' ago';
    return plural((int)floor($d / 30), 'month') . ' ago';
}

page_head('Home', 'home', ['css' => []]);
?>
<section class="hero">
  <div class="hero-print">
    <?php if ($memory): ?>
      <p class="hs-kicker">Photo of the Month</p>
      <button type="button" class="print" data-open="<?= (int)$memory['id'] ?>" aria-label="Open the photo of the month, <?= h($monthLabel) ?>">
        <span class="print-photo"><img class="hs-img on" src="media.php?id=<?= (int)$memory['id'] ?>&amp;s=medium" alt="<?= h($memory['caption'] ?: 'A photo from ' . $monthLabel) ?>"></span>
        <span class="print-cap"><?= h($monthLabel) ?></span>
      </button>
      <p class="print-note" id="hsNote"><?= h(implode(' · ', array_filter([$memory['caption'] ?: $memory['place'], date('F j, Y', strtotime($memory['taken']))]))) ?></p>
    <?php else: ?>
      <a class="print print-empty" href="upload.php">
        <span class="print-photo"><?= icon('camera') ?></span>
        <span class="print-cap">Photo of the Month</span>
      </a>
    <?php endif; ?>
  </div>

  <div class="hero-copy">
    <p class="greet"><?= h($greet) ?>, <?= h($me['display_name']) ?> <?= h($me['emoji']) ?></p>
    <?php if ($t && !$t['future']): ?>
      <h1 class="display hero-title">
        <span class="count" data-count="<?= (int)$t['days'] ?>"><?= number_format($t['days']) ?></span> days
        of you and <?= h($partner ? $partner['display_name'] : 'her') ?>
      </h1>
      <p class="muted hero-sub">
        <?php $bits = [];
        if ($t['y']) $bits[] = plural($t['y'], 'year');
        if ($t['m']) $bits[] = plural($t['m'], 'month');
        if ($t['d'] || !$bits) $bits[] = plural($t['d'], 'day');
        echo h(implode(', ', $bits)); ?> since <?= h(date('F j, Y', strtotime($t['start']))) ?>
      </p>
      <div class="chips">
        <div class="chip">
          <?= icon('calendar') ?>
          <span><strong><?= $t['next_in'] === 0 ? 'Happy anniversary!' : 'Anniversary ' . h(rel_days($t['next_in'])) ?></strong>
          <small>Year <?= (int)$t['next_years'] ?> · <?= h(date('F j', strtotime($t['next_date']))) ?></small></span>
        </div>
        <?php if ($t['milestone']): ?>
        <div class="chip">
          <?= icon('heart') ?>
          <span><strong>Day <?= number_format($t['milestone']['days']) ?> <?= h(rel_days($t['milestone']['in'])) ?></strong>
          <small><?= h(date('F j, Y', strtotime($t['milestone']['date']))) ?></small></span>
        </div>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <h1 class="display hero-title"><?= h(setting('couple_title', 'Our Story')) ?></h1>
      <p class="muted hero-sub">Add the day you got together in Settings to start the day counter.</p>
      <div class="chips"><a class="chip" href="settings.php"><?= icon('calendar') ?><span><strong>Set our anniversary</strong></span></a></div>
    <?php endif; ?>
  </div>
</section>

<?php if ($surprise || $unlocked || $lastNote): ?>
<section class="stack">
  <?php if ($surprise): ?>
  <a class="banner gift" href="notes.php">
    <?= icon('gift') ?>
    <span><strong><?= $surprise['count'] === 1 ? 'A surprise is waiting' : $surprise['count'] . ' surprises are waiting' ?></strong>
    <small>from <?= h($partner['display_name']) ?> · the next one opens <?= h(until_text($surprise['next'])) ?></small></span>
  </a>
  <?php endif; ?>
  <?php if ($unlocked): ?>
  <a class="banner open" href="<?= $unlocked['photos'] ? 'gallery.php' : 'notes.php' ?>">
    <?= icon('heart', 'filled') ?>
    <span><strong>A surprise just opened</strong>
    <small><?php $b = []; if ($unlocked['photos']) $b[] = plural($unlocked['photos'], 'new photo'); if ($unlocked['notes']) $b[] = plural($unlocked['notes'], 'new note'); echo h(implode(' and ', $b)); ?> from <?= h($partner['display_name']) ?></small></span>
  </a>
  <?php endif; ?>
  <?php if ($lastNote): ?>
  <a class="banner note" href="notes.php">
    <?= icon('mail') ?>
    <span><strong><?= h($partner['display_name']) ?> wrote:</strong>
    <small class="note-line">“<?= h(str_cut($lastNote['body'], 140)) ?>”</small></span>
  </a>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($onThisDay): ?>
<section class="block">
  <div class="block-head"><h2 class="h2">On this day</h2><span class="muted small"><?= h(date('F j')) ?></span></div>
  <div class="strip">
    <?php foreach ($onThisDay as $p): ?>
      <button type="button" class="strip-item" data-open="<?= $p['id'] ?>">
        <img loading="lazy" src="media.php?id=<?= $p['id'] ?>&amp;s=thumb" alt="">
        <span><?= h(date('Y', strtotime($p['taken']))) ?></span>
      </button>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="block">
  <div class="block-head"><h2 class="h2">Latest</h2><a class="link" href="gallery.php">All photos</a></div>
  <?php if ($recent): ?>
  <div class="strip">
    <?php foreach ($recent as $p): ?>
      <button type="button" class="strip-item" data-open="<?= $p['id'] ?>">
        <img loading="lazy" src="media.php?id=<?= $p['id'] ?>&amp;s=thumb" alt="<?= h($p['caption']) ?>">
        <?php if ($p['fav']): ?><i class="strip-heart"><?= icon('heart', 'filled') ?></i><?php endif; ?>
      </button>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="empty card pad">
    <?= icon('camera') ?>
    <h3 class="h3">Nothing here yet</h3>
    <p class="muted">Add your first photos and they will show up on this page.</p>
    <a class="btn btn-primary" href="upload.php"><?= icon('plus') ?> Add photos</a>
  </div>
  <?php endif; ?>
</section>

<section class="stats" aria-label="Our collection">
  <a href="gallery.php"><strong><?= number_format($total) ?></strong><span>photos</span></a>
  <a href="albums.php"><strong><?= number_format($albumCount) ?></strong><span>albums</span></a>
  <a href="gallery.php?fav=1"><strong><?= number_format($favCount) ?></strong><span>your hearts</span></a>
  <a href="gallery.php?both=1"><strong><?= number_format($bothCount) ?></strong><span>loved by both</span></a>
</section>

<script>window.HOME_SLIDES = <?= json_encode($jsSlides, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script>window.HOME_PHOTOS = <?= json_encode($jsPhotos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<?php page_foot(['viewer.js', 'home.js']);