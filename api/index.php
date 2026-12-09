<?php
/**
 * Vercel entry point: every request that is not a static file (CSS, JS, images, fonts) comes in
 * here and is handed to the right page of the website or admin.
 * On classic hosting (Strato) this file is not used – Apache runs the pages directly.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$path = '/' . ltrim((string)($_GET['__path'] ?? parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? ''), '/');
unset($_GET['__path']);
$_SERVER['QUERY_STRING'] = http_build_query($_GET);

$file = null;
if ($path === '/' || $path === '/index.php') {
    $file = '/index.php';
} elseif (preg_match('~^/(pl|nl|en)/?$~', $path, $m)) {
    $_GET['lang'] = $m[1];
    $file = '/index.php';
} elseif ($path === '/track.php' || $path === '/sitemap.php') {
    $file = $path;
} elseif ($path === '/sitemap.xml') {
    $file = '/sitemap.php';
} elseif ($path === '/admin') {
    header('Location: /admin/', true, 301);   // admin links are relative to /admin/
    exit;
} elseif ($path === '/admin/') {
    $file = '/admin/index.php';
} elseif (preg_match('~^/admin/([a-z]+)\.php$~', $path, $m) && is_file("$root/admin/{$m[1]}.php")) {
    $file = $path;
}

if ($file === null) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>404</title>'
       . '<body style="font-family:system-ui;background:#111;color:#faf6f0;display:grid;place-items:center;min-height:90vh;text-align:center">'
       . '<div><p style="letter-spacing:.2em;color:#c6a45a">MM HAIR DESIGN</p><h1 style="font-weight:400">Page not found</h1><p><a style="color:#c6a45a" href="/">Go to the homepage →</a></p></div>';
    exit;
}

$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = $file;
$_SERVER['SCRIPT_FILENAME'] = $root . $file;
chdir(dirname($root . $file));
require $root . $file;
