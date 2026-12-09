<?php
require __DIR__ . '/_init.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';

    if ($a === 'reorder_services' || $a === 'reorder_categories') {
        $table = $a === 'reorder_services' ? 'services' : 'categories';
        $ids = json_decode((string)($_POST['ids'] ?? '[]'), true) ?: [];
        $st = db()->prepare("UPDATE $table SET sort = ? WHERE id = ?");
        foreach (array_values($ids) as $i => $id) $st->execute([$i, (int)$id]);
        header('Content-Type: application/json');
        exit('{"ok":true}');
    }

    if ($a === 'save_prices') {
        $st = db()->prepare('UPDATE services SET price = ?, duration = ? WHERE id = ?');
        foreach ((array)($_POST['price'] ?? []) as $id => $price) {
            $dur = (int)($_POST['duration'][$id] ?? 0);
            $st->execute([trim(mb_substr((string)$price, 0, 40)), $dur > 0 ? $dur : null, (int)$id]);
        }
        flash('Prices saved.');
        redirect('services.php');
    }

    if ($a === 'save_service') {
        $id = (int)($_POST['id'] ?? 0);
        $data = post_i18n('name', 160) + post_i18n('note', 300) + [
            'price'       => trim(mb_substr((string)($_POST['price'] ?? ''), 0, 40)),
            'duration'    => ((int)($_POST['duration'] ?? 0)) ?: null,
            'active'      => empty($_POST['active']) ? 0 : 1,
            'category_id' => (int)($_POST['category_id'] ?? 0),
        ];
        if ($data['name_' . DEFAULT_LANG] === '') { flash('A Dutch name is required.', 'error'); redirect('services.php'); }
        if ($id) {
            $set = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
            db()->prepare("UPDATE services SET $set WHERE id = :id")->execute($data + ['id' => $id]);
            flash('Treatment saved.');
        } else {
            $st = db()->prepare('SELECT COALESCE(MAX(sort), 0) + 1 FROM services WHERE category_id = ?');
            $st->execute([$data['category_id']]);
            $data['sort'] = (int)$st->fetchColumn();
            $cols = implode(', ', array_keys($data));
            $ph = implode(', ', array_map(fn($k) => ":$k", array_keys($data)));
            db()->prepare("INSERT INTO services($cols) VALUES($ph)")->execute($data);
            flash('Treatment added.');
        }
        redirect('services.php#cat-' . $data['category_id']);
    }

    if ($a === 'delete_service') {
        db()->prepare('DELETE FROM services WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('Treatment deleted.');
        redirect('services.php');
    }

    if ($a === 'save_category') {
        $id = (int)($_POST['id'] ?? 0);
        $data = post_i18n('eyebrow', 80) + post_i18n('title', 80) + post_i18n('descr', 300) + ['active' => empty($_POST['active']) ? 0 : 1];
        if ($data['title_' . DEFAULT_LANG] === '') { flash('A Dutch title is required.', 'error'); redirect('services.php'); }
        if ($id) {
            $set = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
            db()->prepare("UPDATE categories SET $set WHERE id = :id")->execute($data + ['id' => $id]);
        } else {
            $data['sort'] = (int)db()->query('SELECT COALESCE(MAX(sort), 0) + 1 FROM categories')->fetchColumn();
            $cols = implode(', ', array_keys($data));
            $ph = implode(', ', array_map(fn($k) => ":$k", array_keys($data)));
            db()->prepare("INSERT INTO categories($cols) VALUES($ph)")->execute($data);
            $id = db_last_id(db(), 'categories');
        }
        flash('Category saved.');
        redirect('services.php#cat-' . $id);
    }

    if ($a === 'delete_category') {
        db()->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('Category and its treatments deleted.');
        redirect('services.php');
    }
}

$cats = db()->query('SELECT * FROM categories ORDER BY sort, id')->fetchAll();
$services = [];
foreach (db()->query('SELECT * FROM services ORDER BY sort, id') as $s) $services[$s['category_id']][] = $s;

admin_header('Services & prices', 'services');
?>
<header class="page-head">
  <div>
    <h1>Services & prices</h1>
    <p class="muted">Leave a price empty to show “On request”. Write prices the way you want them shown, e.g. <code>€ 45</code> or <code>vanaf € 85</code>. The cards on the website show the price of the first treatment in each category as “From € …” – so keep the main treatment (e.g. Knippen) at the top. Drag <span class="handle-demo">⠿</span> to change the order.</p>
  </div>
  <button class="b" data-open="#newCat">+ New category</button>
</header>

<form method="post" id="pricesForm">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="save_prices">
</form>

<div class="sortable-cats" data-sortable="reorder_categories">
<?php foreach ($cats as $c): ?>
<section class="card cat-card" id="cat-<?= $c['id'] ?>" data-id="<?= $c['id'] ?>">
  <div class="card-head">
    <h2><span class="handle" title="Drag to reorder">⠿</span> <?= e($c['title_nl']) ?> <?= $c['active'] ? '' : '<span class="badge b-cancelled">Hidden</span>' ?></h2>
    <button class="b b-quiet b-small" data-open="#editCat<?= $c['id'] ?>">Edit category</button>
  </div>

  <div class="svc-list" data-sortable="reorder_services">
    <?php foreach ($services[$c['id']] ?? [] as $s): ?>
    <div class="svc <?= $s['active'] ? '' : 'is-off' ?>" data-id="<?= $s['id'] ?>">
      <span class="handle" title="Drag to reorder">⠿</span>
      <div class="svc-name">
        <b><?= e($s['name_nl']) ?></b>
        <small class="muted"><?= e($s['name_en']) ?> · <?= e($s['name_pl']) ?><?= $s['active'] ? '' : ' · hidden' ?></small>
      </div>
      <label class="svc-price"><span class="sr">Price</span>
        <input form="pricesForm" name="price[<?= $s['id'] ?>]" value="<?= e($s['price']) ?>" placeholder="On request"></label>
      <label class="svc-dur"><span class="sr">Minutes</span>
        <input form="pricesForm" type="number" min="0" step="5" name="duration[<?= $s['id'] ?>]" value="<?= e((string)$s['duration']) ?>" placeholder="min"></label>
      <button type="button" class="b b-quiet b-small" data-open="#editSvc<?= $s['id'] ?>">Edit</button>
    </div>
    <?php endforeach; ?>
  </div>
  <?php if (empty($services[$c['id']])): ?><p class="empty">No treatments yet.</p><?php endif; ?>
  <div class="row-actions">
    <button class="b b-primary" form="pricesForm">Save prices</button>
    <button type="button" class="b" data-open="#newSvc<?= $c['id'] ?>">+ Add treatment</button>
  </div>
</section>
<?php endforeach; ?>
</div>

<?php
function svc_dialog(array $s, array $cats, string $dlgId): void { ?>
  <dialog class="dlg" id="<?= $dlgId ?>">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_service">
      <input type="hidden" name="id" value="<?= (int)($s['id'] ?? 0) ?>">
      <header><h2><?= !empty($s['id']) ? 'Edit treatment' : 'New treatment' ?></h2><button type="button" class="x" data-close aria-label="Close">×</button></header>
      <?= i18n_inputs('name', $s, 'Name', 'line', true) ?>
      <?= i18n_inputs('note', $s, 'Small note under the name (optional)') ?>
      <div class="f-row">
        <label class="f"><span>Price</span><input name="price" value="<?= e($s['price'] ?? '') ?>" placeholder="e.g. € 45 – empty = On request"></label>
        <label class="f"><span>Duration (minutes)</span><input type="number" min="0" step="5" name="duration" value="<?= e((string)($s['duration'] ?? '')) ?>"></label>
      </div>
      <div class="f-row">
        <label class="f"><span>Category</span><select name="category_id">
          <?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>" <?= (int)$c['id'] === (int)$s['category_id'] ? 'selected' : '' ?>><?= e($c['title_nl']) ?></option><?php endforeach; ?>
        </select></label>
        <label class="chk f-chk"><input type="checkbox" name="active" value="1" <?= ($s['active'] ?? 1) ? 'checked' : '' ?>> Show on website</label>
      </div>
      <footer>
        <?php if (!empty($s['id'])): ?>
          <button class="b b-danger" name="action" value="delete_service" formnovalidate data-confirm="Delete “<?= e($s['name_nl']) ?>”?">Delete</button>
        <?php endif; ?>
        <span class="grow"></span>
        <button type="button" class="b b-quiet" data-close>Cancel</button>
        <button class="b b-primary">Save treatment</button>
      </footer>
    </form>
  </dialog>
<?php }

function cat_dialog(array $c, string $dlgId): void { ?>
  <dialog class="dlg" id="<?= $dlgId ?>">
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save_category">
      <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
      <header><h2><?= !empty($c['id']) ? 'Edit category' : 'New category' ?></h2><button type="button" class="x" data-close aria-label="Close">×</button></header>
      <?= i18n_inputs('title', $c, 'Title (e.g. Voor Haar)', 'line', true) ?>
      <?= i18n_inputs('eyebrow', $c, 'Small line above the title') ?>
      <?= i18n_inputs('descr', $c, 'Short description', 'area') ?>
      <label class="chk"><input type="checkbox" name="active" value="1" <?= ($c['active'] ?? 1) ? 'checked' : '' ?>> Show on website</label>
      <footer>
        <?php if (!empty($c['id'])): ?>
          <button class="b b-danger" name="action" value="delete_category" formnovalidate data-confirm="Delete the category “<?= e($c['title_nl']) ?>” and ALL its treatments?">Delete category</button>
        <?php endif; ?>
        <span class="grow"></span>
        <button type="button" class="b b-quiet" data-close>Cancel</button>
        <button class="b b-primary">Save category</button>
      </footer>
    </form>
  </dialog>
<?php }

foreach ($cats as $c) {
    cat_dialog($c, 'editCat' . $c['id']);
    svc_dialog(['category_id' => $c['id']], $cats, 'newSvc' . $c['id']);
    foreach ($services[$c['id']] ?? [] as $s) svc_dialog($s, $cats, 'editSvc' . $s['id']);
}
cat_dialog([], 'newCat');

admin_footer();
