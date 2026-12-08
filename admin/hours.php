<?php
require __DIR__ . '/_init.php';
require_login();

$valid = fn($t) => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$t) ? $t : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';

    if ($a === 'save_hours') {
        $st = db()->prepare('INSERT INTO hours(day, open, close, closed) VALUES(?,?,?,?) ON CONFLICT(day) DO UPDATE SET open = excluded.open, close = excluded.close, closed = excluded.closed');
        for ($d = 1; $d <= 7; $d++) {
            $open = $valid($_POST['open'][$d] ?? '') ?? '09:00';
            $close = $valid($_POST['close'][$d] ?? '') ?? '17:00';
            $closed = empty($_POST['openday'][$d]) ? 1 : 0;
            if (!$closed && $close <= $open) {
                flash(day_name($d, 'en') . ': closing time must be after opening time.', 'error');
                redirect('hours.php');
            }
            $st->execute([$d, $open, $close, $closed]);
        }
        set_setting('hours_checked', '1');
        flash('Opening hours saved.');
        redirect('hours.php');
    }

    if ($a === 'add_closure') {
        $from = $_POST['date_from'] ?? '';
        $to = ($_POST['date_to'] ?? '') ?: $from;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $to < $from) {
            flash('Choose a valid start date (and an end date on or after it).', 'error');
        } else {
            db()->prepare('INSERT INTO closures(date_from, date_to, reason) VALUES(?,?,?)')
                ->execute([$from, $to, trim(mb_substr((string)($_POST['reason'] ?? ''), 0, 120))]);
            flash('Closed period added. It is shown on the website until it has passed.');
        }
        redirect('hours.php#closures');
    }

    if ($a === 'delete_closure') {
        db()->prepare('DELETE FROM closures WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('Closed period removed.');
        redirect('hours.php#closures');
    }
}

$hours = hours_all();
$closures = db()->query('SELECT * FROM closures ORDER BY date_from DESC')->fetchAll();
$today = date('Y-m-d');

admin_header('Opening hours', 'hours');
?>
<header class="page-head">
  <div>
    <h1>Opening hours</h1>
    <p class="muted">Shown on the website (with a live “Open now / Closed” badge) and in Google search results.</p>
  </div>
</header>

<?php if (setting('hours_checked') !== '1'): ?>
  <div class="flash flash-warn">These are example hours from the new website setup – please check and save them.</div>
<?php endif; ?>

<form class="card" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save_hours">
  <h2>Weekly hours</h2>
  <div class="hours-edit">
    <?php for ($d = 1; $d <= 7; $d++): $h = $hours[$d] ?? ['open' => '09:00', 'close' => '17:00', 'closed' => 1]; ?>
    <div class="h-row <?= $h['closed'] ? 'is-closed' : '' ?>">
      <label class="chk h-day"><input type="checkbox" name="openday[<?= $d ?>]" value="1" <?= $h['closed'] ? '' : 'checked' ?> data-toggle-row> <b><?= e(day_name($d, 'en')) ?></b></label>
      <label><span class="sr">Opens</span><input type="time" name="open[<?= $d ?>]" value="<?= e($h['open']) ?>" step="900"></label>
      <span class="muted">to</span>
      <label><span class="sr">Closes</span><input type="time" name="close[<?= $d ?>]" value="<?= e($h['close']) ?>" step="900"></label>
      <span class="h-closed muted">Closed</span>
    </div>
    <?php endfor; ?>
  </div>
  <div class="row-actions sticky-save"><button class="b b-primary">Save opening hours</button></div>
</form>

<section class="card" id="closures">
  <h2>Holidays & closed days</h2>
  <p class="muted">Add days off, holidays or training days. They are shown under the opening hours on the website until they have passed.</p>
  <form method="post" class="f-row f-row-4 align-end">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add_closure">
    <label class="f"><span>From</span><input type="date" name="date_from" required min="<?= $today ?>"></label>
    <label class="f"><span>Until (optional)</span><input type="date" name="date_to" min="<?= $today ?>"></label>
    <label class="f"><span>Reason (shown on site, optional)</span><input name="reason" placeholder="e.g. Vakantie / Holiday"></label>
    <button class="b b-primary">Add closed period</button>
  </form>

  <?php if ($closures): ?>
  <div class="table-wrap"><table class="t mt">
    <thead><tr><th>Period</th><th>Reason</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($closures as $c): $past = $c['date_to'] < $today; ?>
      <tr class="<?= $past ? 'is-past' : '' ?>">
        <td><?= e(date('d M Y', strtotime($c['date_from']))) ?><?= $c['date_to'] !== $c['date_from'] ? ' – ' . e(date('d M Y', strtotime($c['date_to']))) : '' ?><?= $past ? ' <small class="muted">(past)</small>' : '' ?></td>
        <td><?= e($c['reason'] ?: '—') ?></td>
        <td class="right"><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="b b-small b-quiet" name="action" value="delete_closure" data-confirm="Remove this closed period?">Remove</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php admin_footer();
