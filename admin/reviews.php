<?php
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($a === 'reorder') {
        $ids = json_decode((string)($_POST['ids'] ?? '[]'), true) ?: [];
        $st = db()->prepare('UPDATE reviews SET sort = ? WHERE id = ?');
        foreach (array_values($ids) as $i => $rid) $st->execute([$i, (int)$rid]);
        header('Content-Type: application/json');
        exit('{"ok":true}');
    }

    if ($a === 'save') {
        $data = [
            'name'    => trim(mb_substr((string)($_POST['name'] ?? ''), 0, 80)),
            'text'    => str_replace("\r\n", "\n", trim(mb_substr((string)($_POST['text'] ?? ''), 0, 1200))),
            'rating'  => max(0, min(5, (int)($_POST['rating'] ?? 5))),
            'source'  => trim(mb_substr((string)($_POST['source'] ?? ''), 0, 40)),
            'visible' => empty($_POST['visible']) ? 0 : 1,
        ];
        if ($data['name'] === '' || $data['text'] === '') {
            flash('Fill in a name and the review text.', 'error');
            redirect('reviews.php');
        }
        if ($id) {
            db()->prepare('UPDATE reviews SET name = :name, text = :text, rating = :rating, source = :source, visible = :visible WHERE id = :id')
                ->execute($data + ['id' => $id]);
            flash('Review saved.');
        } else {
            $data['sort'] = (int)db()->query('SELECT COALESCE(MIN(sort), 0) - 1 FROM reviews')->fetchColumn();
            db()->prepare('INSERT INTO reviews(name, text, rating, source, visible, sort) VALUES(:name, :text, :rating, :source, :visible, :sort)')
                ->execute($data);
            flash('Review added – it is now on the website.');
        }
        redirect('reviews.php');
    }

    if ($a === 'toggle') {
        db()->prepare('UPDATE reviews SET visible = 1 - visible WHERE id = ?')->execute([$id]);
        redirect('reviews.php#r' . $id);
    }

    if ($a === 'delete') {
        db()->prepare('DELETE FROM reviews WHERE id = ?')->execute([$id]);
        flash('Review deleted.');
        redirect('reviews.php');
    }

    if ($a === 'google_url') {
        $url = trim((string)($_POST['google_review_url'] ?? ''));
        if ($url !== '' && !preg_match('~^https?://~i', $url)) $url = 'https://' . $url;
        set_setting('google_review_url', mb_substr($url, 0, 500));
        flash($url ? 'Google review link saved.' : 'Google review link removed.');
        redirect('reviews.php');
    }
}

$reviews = db()->query('SELECT * FROM reviews ORDER BY sort, id')->fetchAll();
$visible = count(array_filter($reviews, fn($r) => $r['visible']));

function review_dialog(array $r, string $dlgId): void { ?>
  <dialog class="dlg" id="<?= $dlgId ?>">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="id" value="<?= (int)($r['id'] ?? 0) ?>">
      <header><h2><?= !empty($r['id']) ? 'Edit review' : 'New review' ?></h2><button type="button" class="x" data-close aria-label="Close">×</button></header>
      <div class="f-row">
        <label class="f"><span>Client name (e.g. “Sanne” or “Sanne V.”)</span><input name="name" value="<?= e($r['name'] ?? '') ?>" required maxlength="80"></label>
        <label class="f"><span>Where it was posted (optional)</span><input name="source" value="<?= e($r['source'] ?? '') ?>" placeholder="Google, Facebook, Instagram…" maxlength="40" list="sources"></label>
      </div>
      <label class="f"><span>Review text – paste it in the language the client wrote it</span><textarea name="text" rows="5" required maxlength="1200"><?= e($r['text'] ?? '') ?></textarea></label>
      <div class="f-row">
        <label class="f"><span>Stars</span><select name="rating">
          <?php for ($i = 5; $i >= 0; $i--): ?><option value="<?= $i ?>" <?= (int)($r['rating'] ?? 5) === $i ? 'selected' : '' ?>><?= $i ? str_repeat('★', $i) . " ($i)" : 'No stars' ?></option><?php endfor; ?>
        </select></label>
        <label class="chk f-chk"><input type="checkbox" name="visible" value="1" <?= ($r['visible'] ?? 1) ? 'checked' : '' ?>> Show on website</label>
      </div>
      <footer>
        <?php if (!empty($r['id'])): ?>
          <button class="b b-danger" name="action" value="delete" formnovalidate data-confirm="Delete the review from <?= e($r['name']) ?>?">Delete</button>
        <?php endif; ?>
        <span class="grow"></span>
        <button type="button" class="b b-quiet" data-close>Cancel</button>
        <button class="b b-primary">Save review</button>
      </footer>
    </form>
  </dialog>
<?php }

admin_header('Reviews', 'reviews');
?>
<header class="page-head">
  <div>
    <h1>Reviews</h1>
    <p class="muted">Kind words from clients, shown on the website. The section only appears once at least one review is visible. Drag <span class="handle-demo">⠿</span> to change the order. Only add real reviews, with the client's permission.</p>
  </div>
  <button class="b b-primary" data-open="#newReview">+ Add review</button>
</header>

<form class="card" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="google_url">
  <h2>“Leave a review on Google” button</h2>
  <div class="f-row-inline">
    <label class="f grow"><span>Your Google review link</span>
      <input name="google_review_url" value="<?= e(setting('google_review_url')) ?>" placeholder="https://g.page/r/…/review"></label>
    <button class="b">Save link</button>
  </div>
  <p class="small muted">Find it in your Google Business Profile: search “MM hair design” on Google while logged in → <b>Ask for reviews</b> → copy the link. Leave empty to hide the button.</p>
</form>

<?php if (!$reviews): ?>
  <section class="card empty">
    <p><b>No reviews yet.</b> Copy a nice review from Google, Facebook or a WhatsApp message (with the client's permission) and add it here.</p>
    <button class="b b-primary" data-open="#newReview">+ Add the first review</button>
  </section>
<?php else: ?>
  <p class="muted small"><?= $visible ?> of <?= count($reviews) ?> reviews shown on the website.</p>
  <div class="rv-list" data-sortable="reorder">
    <?php foreach ($reviews as $r): ?>
    <article class="card rv <?= $r['visible'] ? '' : 'is-off' ?>" id="r<?= $r['id'] ?>" data-id="<?= $r['id'] ?>">
      <span class="handle" title="Drag to reorder">⠿</span>
      <div class="rv-body">
        <div class="rv-top">
          <b><?= e($r['name']) ?></b>
          <?php if ($r['rating']): ?><span class="rv-stars"><?= str_repeat('★', (int)$r['rating']) ?></span><?php endif; ?>
          <?php if ($r['source']): ?><span class="muted small"><?= e($r['source']) ?></span><?php endif; ?>
          <?php if (!$r['visible']): ?><span class="badge b-cancelled">Hidden</span><?php endif; ?>
        </div>
        <p><?= nl($r['text']) ?></p>
      </div>
      <form method="post" class="rv-actions">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $r['id'] ?>">
        <button type="button" class="b b-small" data-open="#editReview<?= $r['id'] ?>">Edit</button>
        <button class="b b-small b-quiet" name="action" value="toggle"><?= $r['visible'] ? 'Hide' : 'Show' ?></button>
      </form>
    </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<datalist id="sources"><option value="Google"><option value="Facebook"><option value="Instagram"><option value="WhatsApp"></datalist>
<?php
review_dialog([], 'newReview');
foreach ($reviews as $r) review_dialog($r, 'editReview' . $r['id']);
admin_footer();
