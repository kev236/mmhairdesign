<?php
declare(strict_types=1);
define('ADMIN_AREA', true);
require dirname(__DIR__) . '/inc/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

const SESSION_HOURS = 8;
const SHORT_LABELS = ['index' => 'Home', 'stats' => 'Stats', 'services' => 'Prices', 'gallery' => 'Photos', 'reviews' => 'Reviews', 'texts' => 'Texts', 'hours' => 'Hours', 'settings' => 'Settings'];

function admin_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['admin_id'] ?? null;
    if (!$id || ($_SESSION['admin_seen'] ?? 0) < time() - SESSION_HOURS * 3600) {
        return $u = null;
    }
    $_SESSION['admin_seen'] = time();
    $st = db()->prepare('SELECT id, username FROM users WHERE id = ?');
    $st->execute([$id]);
    return $u = ($st->fetch() ?: null);
}

/** Image address for admin pages (which live one folder down). */
function admin_media(?string $path): string
{
    $u = media_url($path);
    return ($u === '' || preg_match('~^https?://~i', $u)) ? $u : '../' . $u;
}

function require_login(): array
{
    $u = admin_user();
    if (!$u) redirect('login.php');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        if (setting('last_change') !== date('Y-m-d')) set_setting('last_change', date('Y-m-d'));
    }
    return $u;
}

function admin_header(string $title, string $active = ''): void
{
    $u = admin_user();
    $links = [
        'index'    => ['Dashboard', 'M3 12l9-9 9 9M5 10v10h14V10'],
        'stats'    => ['Statistics', 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
        'services' => ['Services & prices', 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01'],
        'gallery'  => ['Gallery', 'M4 5h16v14H4zM4 15l4-4 5 5 3-3 4 4'],
        'reviews'  => ['Reviews', 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z'],
        'texts'    => ['Texts', 'M4 7V5h16v2M9 19h6M12 5v14'],
        'hours'    => ['Opening hours', 'M12 7v5l3 2M12 21a9 9 0 110-18 9 9 0 010 18z'],
        'settings' => ['Settings', 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z'],
    ];
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#111111">
<meta name="robots" content="noindex, nofollow">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> · MM hair design admin</title>
<link rel="icon" href="../assets/images/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= '../' . asset('admin/assets/admin.css') ?>">
</head>
<body class="admin">
<?php if ($u): ?>
<header class="m-top">
  <a class="side-brand" href="index.php"><b>MM</b> hair design</a>
  <a class="m-link" href="../" target="_blank" rel="noopener">Website ↗</a>
  <a class="m-link" href="logout.php">Log out</a>
</header>
<aside class="side">
  <a class="side-brand" href="index.php"><b>MM</b> hair design <small>Admin</small></a>
  <nav class="side-nav">
    <?php foreach ($links as $key => [$label, $icon]): ?>
      <a href="<?= $key ?>.php" class="<?= $active === $key ? 'active' : '' ?><?= $key === 'stats' ? ' desk-only' : '' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $icon ?>"/></svg>
        <span class="l-long"><?= e($label) ?></span><span class="l-short"><?= e(SHORT_LABELS[$key] ?? $label) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a href="../" target="_blank" rel="noopener">View website ↗</a>
    <span class="muted"><?= e($u['username']) ?> · <a href="logout.php">Log out</a></span>
  </div>
</aside>
<?php endif; ?>
<main class="content">
  <?php if (ON_VERCEL && db_url() === ''): ?>
    <div class="flash flash-error" role="alert"><b>No database connected – changes will be lost.</b> In Vercel, open this project → Storage → add <b>Neon (Postgres)</b> and connect it, then redeploy.</div>
  <?php endif; ?>
  <?php foreach (flashes() as [$type, $msg]): ?>
    <div class="flash flash-<?= e($type) ?>" role="status"><?= e($msg) ?></div>
  <?php endforeach; ?>
<?php
}

function admin_footer(): void
{
    echo '</main><script src="../' . asset('admin/assets/admin.js') . '"></script></body></html>';
}

/** Read 3-language inputs like name[nl], name[en], name[pl] from POST into column => value. */
function post_i18n(string $field, int $max = 2000): array
{
    $out = [];
    foreach (array_keys(LANGS) as $l) {
        $out["{$field}_{$l}"] = trim(mb_substr((string)($_POST[$field][$l] ?? ''), 0, $max));
    }
    return $out;
}

/** Render 3 inputs (one per language) for a translatable field. */
function i18n_inputs(string $field, array $row, string $label, string $type = 'line', bool $required = false): string
{
    $h = '<fieldset class="i18n"><legend>' . e($label) . '</legend><div class="i18n-grid">';
    foreach (LANGS as $code => $lbl) {
        $v = e($row["{$field}_{$code}"] ?? '');
        $req = $required && $code === DEFAULT_LANG ? ' required' : '';
        $h .= '<label><span class="lang-tag">' . $lbl . '</span>';
        $h .= $type === 'area'
            ? "<textarea name=\"{$field}[{$code}]\" rows=\"3\"{$req}>{$v}</textarea>"
            : "<input type=\"text\" name=\"{$field}[{$code}]\" value=\"{$v}\"{$req}>";
        $h .= '</label>';
    }
    return $h . '</div></fieldset>';
}
