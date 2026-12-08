<?php
declare(strict_types=1);

const SCHEMA_VERSION = '4';

/** Shared PDO connection; creates and seeds the database on first use. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    global $CONFIG;

    $path = $CONFIG['db_path'];
    $isNew = !is_file($path);
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0775, true);
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    migrate($pdo);
    require_once __DIR__ . '/seed.php';
    if ($isNew || !(int)$pdo->query('SELECT COUNT(*) FROM texts')->fetchColumn()) {
        seed($pdo);
    }
    // After a website update: add any new default texts/settings (once per version)
    $ver = $pdo->query("SELECT value FROM settings WHERE key = 'schema_version'")->fetchColumn();
    if ($ver !== SCHEMA_VERSION) {
        seed_defaults($pdo);
        $pdo->prepare("INSERT INTO settings(key, value) VALUES('schema_version', ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value")->execute([SCHEMA_VERSION]);
    }
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $l = array_keys(LANGS);
    $cols = fn(string $f) => implode(', ', array_map(fn($x) => "{$f}_{$x} TEXT NOT NULL DEFAULT ''", $l));

    $pdo->exec("
    CREATE TABLE IF NOT EXISTS settings (
        key   TEXT PRIMARY KEY,
        value TEXT NOT NULL DEFAULT ''
    );
    CREATE TABLE IF NOT EXISTS texts (
        key   TEXT NOT NULL,
        lang  TEXT NOT NULL,
        value TEXT NOT NULL DEFAULT '',
        PRIMARY KEY (key, lang)
    );
    CREATE TABLE IF NOT EXISTS categories (
        id     INTEGER PRIMARY KEY AUTOINCREMENT,
        sort   INTEGER NOT NULL DEFAULT 0,
        active INTEGER NOT NULL DEFAULT 1,
        {$cols('eyebrow')}, {$cols('title')}, {$cols('descr')}
    );
    CREATE TABLE IF NOT EXISTS services (
        id          INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
        sort        INTEGER NOT NULL DEFAULT 0,
        active      INTEGER NOT NULL DEFAULT 1,
        price       TEXT NOT NULL DEFAULT '',
        duration    INTEGER,
        {$cols('name')}, {$cols('note')}
    );
    CREATE TABLE IF NOT EXISTS gallery (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        file       TEXT NOT NULL,
        thumb      TEXT NOT NULL DEFAULT '',
        alt        TEXT NOT NULL DEFAULT '',
        sort       INTEGER NOT NULL DEFAULT 0,
        visible    INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS hours (
        day    INTEGER PRIMARY KEY,  -- 1 = Monday … 7 = Sunday
        open   TEXT NOT NULL DEFAULT '09:00',
        close  TEXT NOT NULL DEFAULT '17:00',
        closed INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS closures (
        id        INTEGER PRIMARY KEY AUTOINCREMENT,
        date_from TEXT NOT NULL,
        date_to   TEXT NOT NULL,
        reason    TEXT NOT NULL DEFAULT ''
    );
    CREATE TABLE IF NOT EXISTS reviews (
        id         INTEGER PRIMARY KEY AUTOINCREMENT,
        name       TEXT NOT NULL,
        text       TEXT NOT NULL,
        rating     INTEGER NOT NULL DEFAULT 5,
        source     TEXT NOT NULL DEFAULT '',
        sort       INTEGER NOT NULL DEFAULT 0,
        visible    INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS users (
        id            INTEGER PRIMARY KEY AUTOINCREMENT,
        username      TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS login_attempts (
        ip TEXT NOT NULL,
        at INTEGER NOT NULL
    );
    -- Cookie-free statistics: daily totals, plus a short-lived list of anonymous daily
    -- visitor hashes (salt changes every day and old rows are deleted) to count unique visitors.
    CREATE TABLE IF NOT EXISTS stats_daily (
        day     TEXT NOT NULL,
        event   TEXT NOT NULL,
        hits    INTEGER NOT NULL DEFAULT 0,
        uniques INTEGER NOT NULL DEFAULT 0,
        PRIMARY KEY (day, event)
    );
    CREATE TABLE IF NOT EXISTS stats_seen (
        day   TEXT NOT NULL,
        hash  TEXT NOT NULL,
        event TEXT NOT NULL,
        PRIMARY KEY (day, hash, event)
    );
    CREATE INDEX IF NOT EXISTS idx_services_cat ON services(category_id, sort);
    ");
}
