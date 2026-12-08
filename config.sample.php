<?php
/**
 * Optional configuration. Copy this file to config.php to change any value.
 * Everything else (texts, prices, photos, hours, contact details) is managed in /admin.
 */
return [
    // Public address of the website (used for Google, link previews, sitemap). No slash at the end.
    'site_url'  => 'https://mmhairdesign.nl',

    // Where the database lives. The default data/ folder is protected by .htaccess.
    // For extra safety you can point this to a folder outside the website folder.
    'db_path'   => __DIR__ . '/data/site.sqlite',

    'timezone'  => 'Europe/Amsterdam',

    'debug'     => false,
];
