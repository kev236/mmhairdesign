<?php
/**
 * MM hair design – core bootstrap.
 * Loaded by every public and admin page.
 *
 * Runs on two kinds of hosting:
 *  - classic PHP hosting (Strato): SQLite file in data/, photos in uploads/
 *  - Vercel: Postgres database (DATABASE_URL) and Vercel Blob for photos (BLOB_READ_WRITE_TOKEN)
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('DATA_DIR', ROOT . '/data');
define('UPLOAD_DIR', ROOT . '/uploads');
define('UPLOAD_URL', 'uploads');
define('ON_VERCEL', getenv('VERCEL') === '1');

/** Languages the site is available in (code => label). First one is the default. */
const LANGS = ['pl' => 'PL', 'nl' => 'NL', 'en' => 'EN'];
const DEFAULT_LANG = 'nl';   // fallback language for texts + admin
const START_LANG = 'pl';     // language the website opens in (until the visitor picks another)

$cfgFile = ROOT . '/config.php';
$CONFIG = ($GLOBALS['CONFIG_OVERRIDE'] ?? []) + (is_file($cfgFile) ? require $cfgFile : []);
$CONFIG += [
    // Public address of the website, used for Google, link previews and the sitemap.
    // Empty = detect automatically from the address the visitor used.
    'site_url'    => getenv('SITE_URL') ?: (ON_VERCEL ? '' : 'https://mmhairdesign.nl'),
    // On Vercel without a database connected, a temporary copy keeps the website working (changes don't last).
    'db_path'     => ON_VERCEL ? sys_get_temp_dir() . '/site.sqlite' : DATA_DIR . '/site.sqlite',
    'timezone'    => 'Europe/Amsterdam',
    'debug'       => getenv('APP_DEBUG') === '1',
    // Photos from the old website that are not in this copy are loaded from here.
    'media_fallback' => 'https://mmhairdesign.nl/',
];

date_default_timezone_set($CONFIG['timezone']);
if (!$CONFIG['debug']) {
    ini_set('display_errors', '0');
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/storage.php';

// Sessions only for the admin (or a browser that already has one): ordinary visitors get no cookie.
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli' && (defined('ADMIN_AREA') || isset($_COOKIE['mmhd']))) {
    if (db_url() !== '') {
        session_set_save_handler(new DbSessionHandler(), true);
    }
    session_name('mmhd');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
