<?php
/**
 * Builds the static, read-only preview of the website for Vercel (folder: preview/).
 *
 *   php tools/build-preview.php
 *
 * The real website (with admin) runs on PHP hosting such as Strato. Vercel cannot store the
 * admin's changes, so the preview is a snapshot with the default content: same design, same texts.
 * Photos that are not in this repository are loaded from the live site (https://mmhairdesign.nl).
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$out  = $root . '/preview';
$tmp  = $root . '/.tmp';
$langs = ['pl' => 'index.html', 'nl' => 'nl.html', 'en' => 'en.html'];   // opens in Polish

if (($argv[1] ?? '') === '--render') {
    // Child process: render one language to stdout
    define('PREVIEW_MODE', true);
    define('PREVIEW_MEDIA_BASE', 'https://mmhairdesign.nl/');
    $GLOBALS['PREVIEW_LANG'] = $argv[2];
    $GLOBALS['CONFIG_OVERRIDE'] = ['db_path' => $argv[3], 'site_url' => 'https://mmhairdesign.nl'];
    $_SERVER['HTTP_HOST'] = 'mmhairdesign.nl';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    chdir($root);
    require $root . '/index.php';
    exit;
}

// Fresh database with the default content
@mkdir($tmp, 0775, true);
$db = $tmp . '/preview.sqlite';
foreach (glob($db . '*') ?: [] as $f) unlink($f);

// Clean output folder
$rm = function (string $dir) use (&$rm) {
    foreach (glob($dir . '/{,.}[!.,!..]*', GLOB_BRACE) ?: [] as $f) is_dir($f) ? ($rm($f) || rmdir($f)) : unlink($f);
};
if (is_dir($out)) $rm($out);
@mkdir($out, 0775, true);

foreach ($langs as $lang => $file) {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' --render ' . escapeshellarg($lang) . ' ' . escapeshellarg($db);
    $html = shell_exec($cmd);
    if (!$html || !str_contains($html, '</html>')) {
        fwrite(STDERR, "Rendering $lang failed:\n" . substr((string)$html, 0, 2000) . "\n");
        exit(1);
    }
    file_put_contents("$out/$file", $html);
    echo "  $file  (" . round(strlen($html) / 1024) . " KB)\n";
}

// Copy static assets
$copy = function (string $src, string $dst) use (&$copy) {
    if (is_dir($src)) {
        @mkdir($dst, 0775, true);
        foreach (scandir($src) as $f) if ($f !== '.' && $f !== '..' && $f !== 'index.html' && $f !== 'README.txt') $copy("$src/$f", "$dst/$f");
    } else {
        copy($src, $dst);
    }
};
$copy("$root/assets", "$out/assets");
copy("$root/site.webmanifest", "$out/site.webmanifest");
file_put_contents("$out/robots.txt", "User-agent: *\nDisallow: /\n"); // the preview must not appear in Google

foreach (glob($db . '*') ?: [] as $f) unlink($f);
echo "Preview built in preview/\n";
