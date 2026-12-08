<?php
require __DIR__ . '/_init.php';
$u = require_login();

if (($_POST['action'] ?? '') === 'hide_checklist') {
    set_setting('setup_checklist', '0');
    redirect('index.php');
}

$today = date('Y-m-d');
$photos   = (int)db()->query('SELECT COUNT(*) FROM gallery WHERE visible = 1')->fetchColumn();
$noPrice  = (int)db()->query("SELECT COUNT(*) FROM services WHERE active = 1 AND price = ''")->fetchColumn();
$reviews  = (int)db()->query('SELECT COUNT(*) FROM reviews WHERE visible = 1')->fetchColumn();
$closures = closures_upcoming();
$next     = $closures[0] ?? null;
$st = db()->prepare('SELECT event, SUM(uniques) n FROM stats_daily WHERE day >= ? GROUP BY event');
$st->execute([date('Y-m-d', strtotime('-6 days'))]);
$week = $st->fetchAll(PDO::FETCH_KEY_PAIR);
$fonts = site_fonts();

$checklist = [
    ['Fill in your prices', 'services.php', $noPrice === 0, $noPrice ? "$noPrice treatments still show “On request”." : 'All treatments have a price.'],
    ['Check your opening hours', 'hours.php', setting('hours_checked') === '1', 'The current hours are examples.'],
    ['Check contact details & address', 'settings.php', setting('settings_checked') === '1', 'Phone, WhatsApp, email and socials are how clients book – make sure they are right.'],
    ['Add a few client reviews', 'reviews.php', $reviews > 0, 'Reviews build trust with new clients. Add your Google review link too.'],
    ['Add a before & after photo (optional)', 'settings.php#beforeafter', setting('before_image') !== '' && setting('after_image') !== '', 'Shows a slider on the website where visitors drag to see the transformation.'],
    ['Read through the texts', 'texts.php', setting('texts_checked') === '1', 'All texts are editable in Dutch, English and Polish.'],
    ['Fonts on your own server (privacy)', '../assets/fonts/README.txt', count($fonts['local']) === count(SITE_FONTS),
        $fonts['local'] ? 'Found: ' . implode(', ', $fonts['local']) . '. ' . (count($fonts['local']) < count(SITE_FONTS) ? 'One font is still loaded from Google.' : 'Nothing is loaded from Google any more.') : 'Fonts are still loaded from Google. Upload the font files to assets/fonts/ – click for instructions.'],
];

admin_header('Dashboard', 'index');
?>
<header class="page-head">
  <div>
    <h1>Hello <?= e(ucfirst($u['username'])) ?></h1>
    <p class="muted"><?= e(format_date($today, 'en')) ?></p>
  </div>
  <a class="b" href="../" target="_blank" rel="noopener">View website ↗</a>
</header>

<?php if (setting('setup_checklist') === '1'): ?>
<section class="card checklist">
  <div class="card-head">
    <h2>Get the website ready</h2>
    <form method="post"><?= csrf_field() ?><button class="b b-quiet" name="action" value="hide_checklist">Hide checklist</button></form>
  </div>
  <ol>
    <?php foreach ($checklist as [$label, $href, $done, $hint]): ?>
    <li class="<?= $done ? 'done' : '' ?>">
      <span class="tick" aria-hidden="true"><?= $done ? '✓' : '' ?></span>
      <div><a href="<?= e($href) ?>"><?= e($label) ?></a><small><?= e($hint) ?></small></div>
    </li>
    <?php endforeach; ?>
  </ol>
</section>
<?php endif; ?>

<section class="stats">
  <a class="stat" href="gallery.php"><b><?= $photos ?></b><span>Photos on the site</span></a>
  <a class="stat <?= $noPrice ? 'stat-hot' : '' ?>" href="services.php"><b><?= $noPrice ?></b><span>Treatments without price</span></a>
  <a class="stat" href="reviews.php"><b><?= $reviews ?></b><span>Reviews shown</span></a>
  <a class="stat" href="hours.php#closures"><b><?= $next ? e(date('d M', strtotime($next['date_from']))) : '—' ?></b><span><?= $next ? 'Next closed day' . ($next['reason'] ? ': ' . e($next['reason']) : '') : 'No closed days planned' ?></span></a>
</section>

<section class="card">
  <div class="card-head"><h2>Last 7 days</h2><a class="b b-quiet" href="stats.php">All statistics →</a></div>
  <div class="mini-stats">
    <a href="stats.php?d=7"><b><?= (int)($week['view'] ?? 0) ?></b><span>Visits</span></a>
    <a href="stats.php?d=7"><b><?= (int)($week['whatsapp'] ?? 0) ?></b><span>WhatsApp</span></a>
    <a href="stats.php?d=7"><b><?= (int)($week['call'] ?? 0) ?></b><span>Calls</span></a>
    <a href="stats.php?d=7"><b><?= (int)($week['email'] ?? 0) ?></b><span>Emails</span></a>
    <a href="stats.php?d=7"><b><?= (int)(($week['instagram'] ?? 0) + ($week['facebook'] ?? 0)) ?></b><span>Socials</span></a>
  </div>
</section>

<section class="card">
  <h2>Quick actions</h2>
  <div class="quick">
    <a href="gallery.php"><b>Upload new photos</b><span>Show your latest work</span></a>
    <a href="services.php"><b>Change prices</b><span>Treatments, prices & durations</span></a>
    <a href="hours.php#closures"><b>Add a holiday / day off</b><span>Shown on the website</span></a>
    <a href="reviews.php"><b>Add a review</b><span>Paste a client's kind words</span></a>
    <a href="settings.php"><b>Announcement bar</b><span>Short message at the top of the site</span></a>
    <a href="texts.php"><b>Edit texts</b><span>NL · EN · PL</span></a>
  </div>
</section>
<?php admin_footer();
