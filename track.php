<?php
/**
 * Cookie-free visitor statistics endpoint (called with navigator.sendBeacon from the website).
 *
 * Privacy: no cookies, no IP addresses stored. A visitor is recognised for one day only, via a hash of
 * (random daily salt + IP + browser). The salt is replaced every day and yesterday's hashes are deleted,
 * so nobody can be tracked across days or identified afterwards.
 */
require __DIR__ . '/inc/bootstrap.php';

const EVENTS = ['view', 'whatsapp', 'call', 'email', 'instagram', 'facebook', 'route', 'map', 'review', 'gallery'];

http_response_code(204);
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;

$event = (string)($_POST['e'] ?? '');
if (!in_array($event, EVENTS, true)) exit;

// Skip bots, and the salon owner's own visits while logged in to the admin
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|headless|lighthouse|monitor|curl|wget|python/i', $ua)) exit;
if (!empty($_SESSION['admin_id'])) exit;

$pdo = db();
$today = date('Y-m-d');

// Rotate the daily salt and forget yesterday's visitors
if (setting('stat_salt_day') !== $today) {
    set_setting('stat_salt', bin2hex(random_bytes(16)));
    set_setting('stat_salt_day', $today);
    $pdo->prepare('DELETE FROM stats_seen WHERE day < ?')->execute([$today]);
}
$hash = substr(hash('sha256', setting('stat_salt') . '|' . client_ip() . '|' . $ua), 0, 32);

$record = function (string $ev) use ($pdo, $today, $hash): void {
    $ins = $pdo->prepare('INSERT INTO stats_seen(day, hash, event) VALUES(?, ?, ?) ON CONFLICT DO NOTHING');
    $ins->execute([$today, $hash, $ev]);
    $isNew = $ins->rowCount() === 1 ? 1 : 0;
    $pdo->prepare('INSERT INTO stats_daily(day, event, hits, uniques) VALUES(?, ?, 1, ?)
                   ON CONFLICT(day, event) DO UPDATE SET hits = stats_daily.hits + 1, uniques = stats_daily.uniques + excluded.uniques')
        ->execute([$today, $ev, $isNew]);
};

$record($event);

// Remember which language visitors read the site in
if ($event === 'view') {
    $lang = (string)($_POST['l'] ?? '');
    if (isset(LANGS[$lang])) $record('lang_' . $lang);
}
