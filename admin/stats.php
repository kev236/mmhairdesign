<?php
require __DIR__ . '/_init.php';
require_login();

$d = (int)($_GET['d'] ?? 30);
$days = in_array($d, [7, 30, 90, 365], true) ? $d : 30;
$from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
$prevFrom = date('Y-m-d', strtotime('-' . (2 * $days - 1) . ' days'));
$prevTo = date('Y-m-d', strtotime('-' . $days . ' days'));

function stats_totals(string $from, string $to): array
{
    $st = db()->prepare('SELECT event, SUM(hits) hits, SUM(uniques) uniques FROM stats_daily WHERE day BETWEEN ? AND ? GROUP BY event');
    $st->execute([$from, $to]);
    $out = [];
    foreach ($st as $r) $out[$r['event']] = ['hits' => (int)$r['hits'], 'uniques' => (int)$r['uniques']];
    return $out;
}

$totals = stats_totals($from, date('Y-m-d'));
$prev = stats_totals($prevFrom, $prevTo);

$st = db()->prepare("SELECT day, uniques FROM stats_daily WHERE event = 'view' AND day >= ? ORDER BY day");
$st->execute([$from]);
$byDay = [];
foreach ($st as $r) $byDay[$r['day']] = (int)$r['uniques'];
$series = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $dd = date('Y-m-d', strtotime("-$i days"));
    $series[$dd] = $byDay[$dd] ?? 0;
}
$max = max([1, ...array_values($series)]);

$visitors = $totals['view']['uniques'] ?? 0;
$contactEvents = ['whatsapp' => 'WhatsApp', 'call' => 'Phone calls', 'email' => 'Emails', 'instagram' => 'Instagram', 'facebook' => 'Facebook'];
$contacts = array_sum(array_map(fn($e) => $totals[$e]['uniques'] ?? 0, array_keys($contactEvents)));
$prevVisitors = $prev['view']['uniques'] ?? 0;
$delta = $prevVisitors ? (int)round(($visitors - $prevVisitors) / $prevVisitors * 100) : null;

$langs = [];
foreach (LANGS as $code => $lbl) $langs[$lbl] = $totals['lang_' . $code]['uniques'] ?? 0;
$langSum = max(1, array_sum($langs));
$fmtDelta = fn(?int $x) => $x === null ? '' : '<span class="delta ' . ($x >= 0 ? 'up' : 'down') . '">' . ($x >= 0 ? '▲' : '▼') . ' ' . abs($x) . '%</span>';
$maxC = max([1, ...array_map(fn($e) => $totals[$e]['uniques'] ?? 0, array_keys($contactEvents))]);

admin_header('Statistics', 'stats');
?>
<header class="page-head">
  <div>
    <h1>Statistics</h1>
    <p class="muted">How many people visit the website and how many get in touch. Your own visits while logged in are not counted.</p>
  </div>
  <nav class="pills" aria-label="Period">
    <?php foreach ([7 => '7 days', 30 => '30 days', 90 => '3 months', 365 => 'Year'] as $opt => $l): ?>
      <a href="?d=<?= $opt ?>" class="<?= $opt === $days ? 'on' : '' ?>"><?= $l ?></a>
    <?php endforeach; ?>
  </nav>
</header>

<section class="stats">
  <div class="stat"><b><?= number_format($visitors, 0, ',', '.') ?></b><span>Visits <?= $fmtDelta($delta) ?></span></div>
  <div class="stat"><b><?= number_format($totals['view']['hits'] ?? 0, 0, ',', '.') ?></b><span>Page views</span></div>
  <div class="stat stat-hot"><b><?= number_format($contacts, 0, ',', '.') ?></b><span>Got in touch (call, WhatsApp, email, socials)</span></div>
  <div class="stat"><b><?= $visitors ? round($contacts / $visitors * 100) . '%' : '—' ?></b><span>Of visits led to contact</span></div>
</section>

<section class="card">
  <div class="card-head"><h2>Visits per day</h2><small class="muted"><?= e(date('d M', strtotime($from))) ?> – today</small></div>
  <?php if (!$visitors): ?>
    <p class="empty">No visits counted yet in this period. Statistics start the moment the new website is online.</p>
  <?php else: ?>
  <div class="chart <?= $days > 90 ? 'chart-dense' : '' ?>" role="img" aria-label="Visits per day, highest <?= $max ?>">
    <?php foreach ($series as $dd => $v): ?>
      <div class="bar" style="--h: <?= round($v / $max * 100, 1) ?>%" title="<?= e(date('D d M', strtotime($dd))) ?>: <?= $v ?> visit<?= $v === 1 ? '' : 's' ?>"><span></span></div>
    <?php endforeach; ?>
  </div>
  <div class="chart-axis"><span><?= e(date('d M', strtotime($from))) ?></span><span>max <?= $max ?> / day</span><span>Today</span></div>
  <?php endif; ?>
</section>

<div class="grid-2">
  <section class="card">
    <h2>How people got in touch</h2>
    <ul class="hbars">
      <?php foreach ($contactEvents as $ev => $label): $v = $totals[$ev]['uniques'] ?? 0; ?>
        <li><span><?= e($label) ?></span><div class="hb"><i style="width: <?= round($v / $maxC * 100) ?>%"></i></div><b><?= $v ?></b></li>
      <?php endforeach; ?>
    </ul>
    <p class="small muted">Counted when someone taps the button on the website (each person once per day).</p>
  </section>
  <section class="card">
    <h2>Other interest</h2>
    <ul class="hbars">
      <?php foreach (['gallery' => 'Opened a photo', 'route' => 'Asked for directions', 'map' => 'Opened the map', 'review' => 'Clicked “Leave a review”'] as $ev => $label): $v = $totals[$ev]['uniques'] ?? 0; ?>
        <li><span><?= e($label) ?></span><div class="hb"><i style="width: <?= $visitors ? round(min(100, $v / max(1, $visitors) * 100)) : 0 ?>%"></i></div><b><?= $v ?></b></li>
      <?php endforeach; ?>
    </ul>
    <h2 class="mt">Language</h2>
    <ul class="hbars">
      <?php foreach ($langs as $lbl => $v): ?>
        <li><span><?= $lbl ?></span><div class="hb"><i style="width: <?= round($v / $langSum * 100) ?>%"></i></div><b><?= round($v / $langSum * 100) ?>%</b></li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<p class="small muted privacy-note">A visit = one person on one day (someone who comes back the next day counts again). 🔒 Privacy-friendly: no cookies, no IP addresses saved, nothing shared with Google or others – so no cookie banner is needed for these statistics. Visitors with “Do Not Track” switched on are not counted.</p>
<?php admin_footer();
