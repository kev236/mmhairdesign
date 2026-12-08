<?php
require __DIR__ . '/_init.php';
require_login();

$schema = require ROOT . '/inc/text_schema.php';
$groups = [];
foreach ($schema as $key => $def) $groups[$def[0]][] = $key;
$groupNames = array_keys($groups);
$g = in_array($_GET['g'] ?? '', $groupNames, true) ? $_GET['g'] : $groupNames[0];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = db()->prepare('INSERT INTO texts(key, lang, value) VALUES(?, ?, ?) ON CONFLICT(key, lang) DO UPDATE SET value = excluded.value');
    db()->beginTransaction();
    foreach ((array)($_POST['text'] ?? []) as $key => $vals) {
        if (!isset($schema[$key])) continue;
        foreach (array_keys(LANGS) as $l) {
            $v = str_replace("\r\n", "\n", trim((string)($vals[$l] ?? '')));
            $st->execute([$key, $l, mb_substr($v, 0, 5000)]);
        }
    }
    db()->commit();
    set_setting('texts_checked', '1');
    flash("“{$g}” texts saved.");
    redirect('texts.php?g=' . urlencode($g));
}

$all = [];
foreach (db()->query('SELECT key, lang, value FROM texts') as $r) $all[$r['key']][$r['lang']] = $r['value'];

$missing = [];
foreach ($groups as $name => $keys) {
    $missing[$name] = 0;
    foreach ($keys as $k) foreach (array_keys(LANGS) as $l) if (($all[$k][$l] ?? '') === '' && ($schema[$k][3] ?? '') !== '') $missing[$name]++;
}

admin_header('Texts', 'texts');
?>
<header class="page-head">
  <div>
    <h1>Texts</h1>
    <p class="muted">Every text on the website, in <?= implode(', ', LANGS) ?>. An empty translation falls back to the Dutch text.</p>
  </div>
</header>

<div class="split">
  <label class="f subnav-select"><span>Section</span>
    <select onchange="location.href='?g='+encodeURIComponent(this.value)">
      <?php foreach ($groupNames as $name): ?><option value="<?= e($name) ?>" <?= $name === $g ? 'selected' : '' ?>><?= e($name) ?><?= $missing[$name] ? " ({$missing[$name]} empty)" : '' ?></option><?php endforeach; ?>
    </select>
  </label>
  <nav class="subnav" aria-label="Text sections">
    <?php foreach ($groupNames as $name): ?>
      <a href="?g=<?= e(urlencode($name)) ?>" class="<?= $name === $g ? 'on' : '' ?>">
        <?= e($name) ?><?php if ($missing[$name]): ?> <em class="count" title="Empty translations"><?= $missing[$name] ?></em><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <form class="card" method="post">
    <?= csrf_field() ?>
    <div class="card-head"><h2><?= e($g) ?></h2><button class="b b-primary">Save</button></div>
    <?php if ($g === 'Announcement bar'): ?>
      <p class="hint">Switch the bar on or off under <a href="settings.php">Settings → Website</a>. It is currently <b><?= setting('announcement_on') === '1' ? 'ON' : 'OFF' ?></b>.</p>
    <?php elseif ($g === 'Before & after'): ?>
      <p class="hint">Choose the two photos in <a href="gallery.php">Gallery</a> (More → Use as “before” / “after” photo) or under <a href="settings.php#beforeafter">Settings</a>.</p>
    <?php endif; ?>

    <?php foreach ($groups[$g] as $key): [, $label, $type] = $schema[$key]; ?>
    <fieldset class="i18n">
      <legend><?= e($label) ?></legend>
      <div class="i18n-grid">
        <?php foreach (LANGS as $code => $lbl): $v = $all[$key][$code] ?? ''; ?>
        <label class="<?= $v === '' && $schema[$key][3] !== '' ? 'is-empty' : '' ?>"><span class="lang-tag"><?= $lbl ?></span>
          <?php if ($type === 'area'): ?>
            <textarea name="text[<?= e($key) ?>][<?= $code ?>]" rows="<?= max(3, min(10, substr_count($v, "\n") + 2 + intdiv(mb_strlen($v), 70))) ?>"><?= e($v) ?></textarea>
          <?php else: ?>
            <input type="text" name="text[<?= e($key) ?>][<?= $code ?>]" value="<?= e($v) ?>">
          <?php endif; ?>
        </label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <?php endforeach; ?>
    <div class="row-actions sticky-save"><button class="b b-primary">Save “<?= e($g) ?>”</button></div>
  </form>
</div>
<?php admin_footer();
