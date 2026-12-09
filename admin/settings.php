<?php
require __DIR__ . '/_init.php';
$u = require_login();

$fields = [
    'Contact details' => [
        'salon_name'       => ['Salon name', 'text'],
        'email'            => ['Email address (clients email you here)', 'email'],
        'phone'            => ['Phone number (clients call you here)', 'text'],
        'whatsapp'         => ['WhatsApp number (international, e.g. +31612345678 – empty hides the button)', 'text'],
        'address'          => ['Address / location (shown on website)', 'area'],
        'map_query'        => ['Address for Google Maps (street + number, postcode, city)', 'text'],
        'instagram'        => ['Instagram link', 'url'],
        'instagram_handle' => ['Instagram name (e.g. @mullermlocek)', 'text'],
        'facebook'         => ['Facebook link', 'url'],
    ],
    'Website' => [
        'announcement_on' => ['Show the announcement bar at the top (edit the text under Texts → Announcement bar)', 'bool'],
        'show_open_badge' => ['Show “Open now / Closed” badge (calculated from your opening hours and holidays)', 'bool'],
        'accent'          => ['Accent colour', 'color'],
    ],
];

$imageSlots = [
    'hero_image'   => ['Top photo (hero)', 'Large photo filling the top of the website. Empty = first gallery photo.'],
    'about_image'  => ['“About” photo', 'Shown next to the “About me” text.'],
    'before_image' => ['Before photo', 'Before & after slider – shown once both photos are set.'],
    'after_image'  => ['After photo', 'Use a photo of the same client, taken from the same angle.'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';

    if ($a === 'save') {
        foreach ($fields as $group) {
            foreach ($group as $key => [$label, $type]) {
                $v = trim((string)($_POST[$key] ?? ''));
                if ($type === 'bool') $v = empty($_POST[$key]) ? '0' : '1';
                if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { flash("“{$label}” is not a valid email address.", 'error'); redirect('settings.php'); }
                if ($type === 'url' && $v !== '' && !preg_match('~^https?://~i', $v)) $v = 'https://' . $v;
                if ($type === 'color' && !preg_match('/^#[0-9a-f]{6}$/i', $v)) $v = '#c6a45a';
                set_setting($key, mb_substr($v, 0, 500));
            }
        }
        set_setting('settings_checked', '1');
        flash('Settings saved.');
        redirect('settings.php');
    }

    if ($a === 'upload_image' && isset($imageSlots[$_POST['slot'] ?? ''])) {
        $slot = $_POST['slot'];
        try {
            [$file] = store_image($_FILES['image'] ?? [], 2000, 900);
            set_setting($slot, $file);
            flash('Photo updated.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect('settings.php#images');
    }

    if ($a === 'clear_image' && isset($imageSlots[$_POST['slot'] ?? ''])) {
        set_setting($_POST['slot'], '');
        flash('Photo removed from this place (it stays in your gallery).');
        redirect('settings.php#images');
    }

    if ($a === 'upload_share') {
        try {
            [$file] = store_image($_FILES['image'] ?? [], 2400, 700);
            set_setting('share_image', $file);
            flash('Link preview photo updated. WhatsApp and Facebook can take a few days to show the new photo for links shared before.');
        } catch (Throwable $ex) {
            flash($ex->getMessage(), 'error');
        }
        redirect('settings.php#preview');
    }

    if ($a === 'clear_share') {
        set_setting('share_image', '');
        flash('Link preview now uses your top photo again.');
        redirect('settings.php#preview');
    }

    if ($a === 'account') {
        $st = db()->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$u['id']]);
        $me = $st->fetch();
        if (!password_verify((string)($_POST['current'] ?? ''), $me['password_hash'])) {
            flash('Your current password is not correct.', 'error');
            redirect('settings.php#account');
        }
        $name = trim((string)($_POST['username'] ?? ''));
        $new = (string)($_POST['new'] ?? '');
        if (mb_strlen($name) < 3) { flash('Username must be at least 3 characters.', 'error'); redirect('settings.php#account'); }
        db()->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$name, $u['id']]);
        if ($new !== '') {
            if (mb_strlen($new) < 10 || $new !== ($_POST['new2'] ?? '')) { flash('New password must be at least 10 characters and typed the same twice.', 'error'); redirect('settings.php#account'); }
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
            session_regenerate_id(true);
        }
        flash('Account updated.');
        redirect('settings.php#account');
    }

    if ($a === 'backup') {
        // All content as one JSON file (works with both SQLite and Postgres)
        $out = ['site' => 'MM hair design', 'exported' => date('c'), 'schema' => SCHEMA_VERSION, 'tables' => []];
        foreach (['settings', 'texts', 'categories', 'services', 'gallery', 'hours', 'closures', 'reviews', 'stats_daily'] as $tbl) {
            $out['tables'][$tbl] = db()->query("SELECT * FROM $tbl")->fetchAll();
        }
        $out['tables']['settings'] = array_values(array_filter($out['tables']['settings'], fn($r) => !in_array($r['key'], ['stat_salt', 'stat_salt_day'], true)));
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="mmhairdesign-backup-' . date('Y-m-d') . '.json"');
        echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

admin_header('Settings', 'settings');
$firstGallery = (string)db()->query('SELECT file FROM gallery WHERE visible = 1 ORDER BY sort, id LIMIT 1')->fetchColumn();
?>
<header class="page-head"><div><h1>Settings</h1><p class="muted">Contact details (this is how clients make an appointment), photos and the look of the website.</p></div></header>

<form class="card" method="post" id="settingsForm">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save">
  <?php foreach ($fields as $group => $items): ?>
    <h2 id="<?= strtolower(strtok($group, ' ')) ?>" class="<?= $group !== array_key_first($fields) ? 'mt' : '' ?>"><?= e($group) ?></h2>
    <div class="f-grid">
    <?php foreach ($items as $key => [$label, $type]): $v = setting($key); ?>
      <?php if ($type === 'bool'): ?>
        <label class="chk f-full"><input type="checkbox" name="<?= $key ?>" value="1" <?= $v === '1' ? 'checked' : '' ?>> <?= e($label) ?></label>
      <?php elseif ($type === 'area'): ?>
        <label class="f"><span><?= e($label) ?></span><textarea name="<?= $key ?>" rows="2"><?= e($v) ?></textarea></label>
      <?php elseif ($type === 'color'): ?>
        <label class="f"><span><?= e($label) ?></span><span class="color-row"><input type="color" name="<?= $key ?>" value="<?= e($v ?: '#c6a45a') ?>"> <small class="muted">MM gold: #c6a45a</small></span></label>
      <?php else: ?>
        <label class="f"><span><?= e($label) ?></span><input type="<?= $type === 'url' ? 'text' : $type ?>" name="<?= $key ?>" value="<?= e($v) ?>"></label>
      <?php endif; ?>
    <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
  <div class="row-actions sticky-save"><button class="b b-primary">Save settings</button></div>
</form>

<section class="card" id="images">
  <h2>Photos on the website</h2>
  <p class="muted">You can also choose these from the <a href="gallery.php">Gallery</a> (More → Use as …).</p>
  <div class="img-slots" id="beforeafter">
    <?php foreach ($imageSlots as $slot => [$label, $hint]):
      $img = setting($slot) ?: ($slot === 'hero_image' ? $firstGallery : ''); ?>
    <form class="img-slot" method="post" enctype="multipart/form-data" data-upload="image" data-done="settings.php#images">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload_image">
      <input type="hidden" name="slot" value="<?= $slot ?>">
      <b><?= e($label) ?></b>
      <?php if ($img): ?><img src="<?= e(admin_media($img)) ?>" alt=""><?php else: ?><div class="img-empty">No photo</div><?php endif; ?>
      <small class="muted"><?= e($hint) ?></small>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
      <div class="row-actions">
        <button class="b b-small">Upload new photo</button>
        <?php if (setting($slot) !== ''): ?><button class="b b-small b-quiet" name="action" value="clear_image" formnovalidate>Remove</button><?php endif; ?>
      </div>
    </form>
    <?php endforeach; ?>
  </div>
</section>

<?php
$share = share_image();
$host = parse_url(site_url(), PHP_URL_HOST) ?: 'mmhairdesign.nl';
?>
<section class="card" id="preview">
  <h2>Link preview</h2>
  <p class="muted">This is how the website looks when someone shares the link on WhatsApp, Facebook, Instagram or in a text message. The title and text come from <a href="texts.php?g=SEO">Texts → SEO</a>.</p>
  <div class="share-wrap">
    <div class="share-card" aria-label="Preview of a shared link">
      <?php if ($share): ?><img src="<?= e(admin_media(str_replace(site_url() . '/', '', $share['url']))) ?>" alt=""><?php else: ?><div class="img-empty">No photo yet</div><?php endif; ?>
      <div class="share-body">
        <small><?= e($host) ?></small>
        <b><?= e(t('meta_title', DEFAULT_LANG)) ?></b>
        <span><?= e(t('meta_description', DEFAULT_LANG)) ?></span>
      </div>
    </div>
    <form method="post" enctype="multipart/form-data" class="share-form" data-upload="image" data-max="2400" data-done="settings.php#preview">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="upload_share">
      <p class="small muted"><?= setting('share_image') ? 'Using your own preview photo.' : 'Automatically made from your top photo (cropped to a wide 1200 × 630 image).' ?> You can choose a different photo – a wide photo works best.</p>
      <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required>
      <div class="row-actions">
        <button class="b b-small">Use this photo</button>
        <?php if (setting('share_image')): ?><button class="b b-small b-quiet" name="action" value="clear_share" formnovalidate>Back to top photo</button><?php endif; ?>
      </div>
    </form>
  </div>
</section>

<form class="card" method="post" id="account" autocomplete="off">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="account">
  <h2>Your login</h2>
  <div class="f-grid">
    <label class="f"><span>Username</span><input name="username" value="<?= e($u['username']) ?>" required autocomplete="username"></label>
    <label class="f"><span>Current password (required to save)</span><input type="password" name="current" required autocomplete="current-password"></label>
    <label class="f"><span>New password (leave empty to keep)</span><input type="password" name="new" minlength="10" autocomplete="new-password"></label>
    <label class="f"><span>Repeat new password</span><input type="password" name="new2" minlength="10" autocomplete="new-password"></label>
  </div>
  <div class="row-actions"><button class="b b-primary">Update login</button></div>
</form>

<form class="card" method="post">
  <?= csrf_field() ?>
  <h2>Backup</h2>
  <p class="muted">Download a copy of all texts, prices, hours and reviews. <?= uses_blob() ? 'Photos are kept in Vercel Blob storage.' : 'Photos are in the <code>uploads</code> folder on your hosting.' ?></p>
  <button class="b" name="action" value="backup">Download backup</button>
</form>
<?php admin_footer();
