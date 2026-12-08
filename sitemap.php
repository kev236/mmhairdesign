<?php
/** XML sitemap for Google: the homepage in every language, linked to each other (hreflang). */
require __DIR__ . '/inc/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

// "Last changed" = the last time anything was saved in the admin
global $CONFIG;
$dbFile = $CONFIG['db_path'];
$lastmod = date('Y-m-d', is_file($dbFile) ? max(filemtime($dbFile), @filemtime($dbFile . '-wal') ?: 0) : time());

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
<?php foreach (LANGS as $code => $_): ?>
  <url>
    <loc><?= e(page_url($code)) ?></loc>
    <lastmod><?= $lastmod ?></lastmod>
    <changefreq>weekly</changefreq>
    <priority><?= $code === DEFAULT_LANG ? '1.0' : '0.8' ?></priority>
<?php foreach (LANGS as $alt => $__): ?>
    <xhtml:link rel="alternate" hreflang="<?= $alt ?>" href="<?= e(page_url($alt)) ?>"/>
<?php endforeach; ?>
    <xhtml:link rel="alternate" hreflang="x-default" href="<?= e(site_url() . '/') ?>"/>
  </url>
<?php endforeach; ?>
</urlset>
