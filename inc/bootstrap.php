<?php
/**
 * MM hair design – core bootstrap.
 * Loaded by every public and admin page.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('DATA_DIR', ROOT . '/data');
define('UPLOAD_DIR', ROOT . '/uploads');
define('UPLOAD_URL', 'uploads');

/** Languages the site is available in (code => label). First one is the default. */
const LANGS = ['pl' => 'PL', 'nl' => 'NL', 'en' => 'EN'];
const DEFAULT_LANG = 'nl';   // fallback language for texts + admin
const START_LANG = 'pl';     // language the website opens in (until the visitor picks another)

$cfgFile = ROOT . '/config.php';
$CONFIG = ($GLOBALS['CONFIG_OVERRIDE'] ?? []) + (is_file($cfgFile) ? require $cfgFile : []);
$CONFIG += [
    // Public address of the website, used for Google, link previews and the sitemap.
    // Empty = detect automatically from the address the visitor used.
    'site_url'    => 'https://mmhairdesign.nl',
    'db_path'     => DATA_DIR . '/site.sqlite',
    'timezone'    => 'Europe/Amsterdam',
    'debug'       => false,
];

date_default_timezone_set($CONFIG['timezone']);
if (!$CONFIG['debug']) {
    ini_set('display_errors', '0');
}

// Sessions only for the admin (or a browser that already has one): ordinary visitors get no cookie.
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli' && (defined('ADMIN_AREA') || isset($_COOKIE['mmhd']))) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('mmhd');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
