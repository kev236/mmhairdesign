<?php
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($a === 'reorder') {
        $ids = json_decode((string)($_POST['ids'] ?? '[]'), true) ?: [];
        $st = db()->prepare('UPDATE gallery SET sort = ? WHERE id = ?');
        foreach (array_values($ids) as $i => $gid) $st->execute([$i, (int)$gid]);
        header('Content-Type: application/json');
        exit('{"ok":true}');
    }

    if ($a === 'upload') {
        $files = $_FILES['photos'] ?? null;
        $ok = 0; $errors = [];
        if ($files && is_array($files['name'])) {
            $sort = (int)db()->query('SELECT COALESCE(MIN(sort), 0) FROM gallery')->fetchColumn();
            $ins = db()->prepare('INSERT INTO gallery(file, thumb, alt, sort) VALUES(?, ?, ?, ?)');
            foreach ($files['name'] as $i => $nm) {
                if ($files['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                try {
                    $tf = $_FILES['thumbs'] ?? null;
                    [$file, $thumb] = store_image([
                        'name' => $nm, 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i],
                    ], 2000, 700, isset($tf['tmp_name'][$i]) ? [
                        'name' => $tf['name'][$i], 'tmp_name' => $tf['tmp_name'][$i], 'error' => $tf['error'][$i], 'size' => $tf['size'][$i],
                    ] : null);
                    $ins->execute([$file, $thumb, setting('salon_name', 'MM hair design'), --$sort]); // newest first
                    $ok++;
                } catch (Throwable $ex) {
                    $errors[] = "$nm: " . $ex->getMessage();
                }
            }
        }
        if ($ok && is_ajax()) $_SESSION['uploaded'] = ($_SESSION['uploaded'] ?? 0) + $ok;
        elseif ($ok) flash("$ok photo" . ($ok > 1 ? 's' : '') . ' added to the top of the gallery.');
        foreach ($errors as $er) flash($er, 'error');
        if (!$ok && !$errors) flash('Choose one or more photos first.', 'warn');
        redirect('gallery.php');
    }

    if ($a === 'update') {
        db()->prepare('UPDATE gallery SET alt = ?, visible = ? WHERE id = ?')
            ->execute([trim(mb_substr((string)($_POST['alt'] ?? ''), 0, 200)), empty($_POST['visible']) ? 0 : 1, $id]);
        flash('Photo updated.');
        redirect('gallery.php#g' . $id);
    }

    $slots = ['set_hero' => ['hero_image', 'This photo is now the large photo at the top of the website.'],
              'set_about' => ['about_image', 'This photo is now shown in the “About” section.'],
              'set_before' => ['before_image', 'This photo is now the “before” photo of the before & after slider.'],
              'set_after' => ['after_image', 'This photo is now the “after” photo of the before & after slider.']];
    if (isset($slots[$a])) {
        $st = db()->prepare('SELECT file FROM gallery WHERE id = ?');
        $st->execute([$id]);
        if ($f = $st->fetchColumn()) {
            set_setting($slots[$a][0], $f);
            flash($slots[$a][1]);
        }
        redirect('gallery.php#g' . $id);
    }

    if ($a === 'delete') {
        $st = db()->prepare('SELECT * FROM gallery WHERE id = ?');
        $st->execute([$id]);
        if ($g = $st->fetch()) {
            db()->prepare('DELETE FROM gallery WHERE id = ?')->execute([$id]);
            $inUse = in_array($g['file'], [setting('hero_image'), setting('about_image'), setting('before_image'), setting('after_image'), setting('share_image')], true);
            if (!$inUse) { delete_upload($g['file']); delete_upload($g['thumb']); }
            flash('Photo deleted.');
        }
        redirect('gallery.php');
    }

    if ($a === 'make_thumbs') {
        $n = 0;
        if (function_exists('imagecreatefromstring')) {
            $up = db()->prepare('UPDATE gallery SET thumb = ? WHERE id = ?');
            foreach (db()->query("SELECT * FROM gallery WHERE thumb = ''")->fetchAll() as $g) {
                $path = ROOT . '/' . $g['file'];
                $info = @getimagesize($path);
                if (!$info || !($src = @imagecreatefromstring(file_get_contents($path)))) continue;
                $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2]] ?? null;
                if (!$ext) continue;
                $dest = UPLOAD_DIR . '/' . pathinfo($g['file'], PATHINFO_FILENAME) . "_t.$ext";
                resize_save($src, 700, $dest, $ext);
                imagedestroy($src);
                $up->execute([UPLOAD_URL . '/' . basename($dest), $g['id']]);
                $n++;
            }
        }
        flash($n ? "Created small preview versions for $n photos – the website now loads faster." : 'All photos already have a preview version.');
        redirect('gallery.php');
    }
}

if (!empty($_SESSION['uploaded'])) {
    $n = (int)$_SESSION['uploaded'];
    unset($_SESSION['uploaded']);
    flash("$n photo" . ($n > 1 ? 's' : '') . ' added to the top of the gallery.');
}

$items = db()->query('SELECT * FROM gallery ORDER BY sort, id')->fetchAll();
$missingThumbs = count(array_filter($items, fn($g) => $g['thumb'] === '' && is_file(ROOT . '/' . $g['file'])));
$roles = [setting('hero_image') => 'Top photo', setting('about_image') => 'About photo', setting('before_image') => 'Before', setting('after_image') => 'After'];

admin_header('Gallery', 'gallery');
?>
<header class="page-head">
  <div>
    <h1>Gallery</h1>
    <p class="muted"><?= count($items) ?> photos. Drag <span class="handle-demo">⠿</span> to change the order – the first photos are shown first on the website.</p>
  </div>
</header>

<?php if (!storage_ready()): ?>
<div class="card notice"><p><b>Photo uploads are not connected yet.</b> In Vercel, open this project → Storage → create a <b>Blob</b> store (public) and connect it, then redeploy. Everything else already works.</p></div>
<?php endif; ?>
<form class="card dropzone" method="post" enctype="multipart/form-data" id="uploadForm" data-upload="photos[]" data-thumb="thumbs[]" data-done="gallery.php">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="upload">
  <label class="dz-inner">
    <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple id="photoInput">
    <b>Drop photos here or click to choose</b>
    <span class="muted">JPG, PNG or WebP · up to 15 MB each · photos are resized automatically</span>
    <span class="dz-files" id="dzFiles"></span>
  </label>
  <button class="b b-primary" id="uploadBtn">Upload photos</button>
</form>

<?php if ($missingThumbs && function_exists('imagecreatefromstring')): ?>
<form class="card notice" method="post">
  <?= csrf_field() ?>
  <p><b><?= $missingThumbs ?> photos have no small preview version</b> (these are the photos from the old website). Creating them makes the gallery load much faster on phones.</p>
  <button class="b" name="action" value="make_thumbs">Create previews now</button>
</form>
<?php endif; ?>

<?php if (!$items): ?>
  <p class="card empty">No photos yet. Upload your first work above.</p>
<?php else: ?>
<div class="g-grid" data-sortable="reorder">
  <?php foreach ($items as $g): ?>
  <article class="g-card <?= $g['visible'] ? '' : 'is-off' ?>" id="g<?= $g['id'] ?>" data-id="<?= $g['id'] ?>">
    <div class="g-img">
      <img src="<?= e(admin_media($g['thumb'] ?: $g['file'])) ?>" alt="" loading="lazy">
      <span class="handle" title="Drag to reorder">⠿</span>
      <div class="g-flags">
        <?php foreach ($roles as $file => $role): if ($file !== '' && $file === $g['file']): ?><span class="badge b-confirmed"><?= $role ?></span><?php endif; endforeach; ?>
        <?php if (!$g['visible']): ?><span class="badge b-cancelled">Hidden</span><?php endif; ?>
      </div>
    </div>
    <form method="post" class="g-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $g['id'] ?>">
      <label class="f"><span>Description (for Google & screen readers)</span>
        <input name="alt" value="<?= e($g['alt']) ?>" maxlength="200"></label>
      <label class="chk"><input type="checkbox" name="visible" value="1" <?= $g['visible'] ? 'checked' : '' ?>> Show on website</label>
      <div class="g-actions">
        <button class="b b-small" name="action" value="update">Save</button>
        <details class="menu">
          <summary class="b b-small b-quiet">More</summary>
          <div class="menu-pop">
            <button name="action" value="set_hero">Use as top photo</button>
            <button name="action" value="set_about">Use as “About” photo</button>
            <button name="action" value="set_before">Use as “before” photo</button>
            <button name="action" value="set_after">Use as “after” photo</button>
            <a href="<?= e(admin_media($g['file'])) ?>" target="_blank" rel="noopener">Open full size ↗</a>
            <button name="action" value="delete" class="danger" data-confirm="Delete this photo permanently?">Delete photo</button>
          </div>
        </details>
      </div>
    </form>
  </article>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php admin_footer();
