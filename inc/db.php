<?php
declare(strict_types=1);

const SCHEMA_VERSION = '5';

/**
 * Database address for Postgres hosting (Vercel/Neon). Empty = use the SQLite file in data/.
 * Vercel sets DATABASE_URL / POSTGRES_URL automatically when a Postgres database is connected.
 */
function db_url(): string
{
    global $CONFIG;
    foreach (['DATABASE_URL', 'POSTGRES_URL', 'POSTGRES_PRISMA_URL'] as $k) {
        $v = getenv($k);
        if (is_string($v) && $v !== '') return $v;
    }
    return (string)($CONFIG['database_url'] ?? '');
}

function db_is_pg(): bool
{
    return db()->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
}

/** ID of the row just inserted (Postgres needs the sequence name). */
function db_last_id(PDO $pdo, string $table): int
{
    return (int)($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql'
        ? $pdo->lastInsertId($table . '_id_seq')
        : $pdo->lastInsertId());
}

function db_connect(): PDO
{
    global $CONFIG;
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
    ];
    $url = db_url();
    if ($url !== '') {
        $p = parse_url($url);
        if (!$p || empty($p['host'])) throw new RuntimeException('DATABASE_URL is not a valid address.');
        parse_str($p['query'] ?? '', $q);
        $local = in_array($p['host'], ['localhost', '127.0.0.1'], true);
        $dsn = 'pgsql:host=' . $p['host']
            . ';port=' . ($p['port'] ?? 5432)
            . ';dbname=' . ltrim($p['path'] ?? '/postgres', '/')
            . ';sslmode=' . ($q['sslmode'] ?? ($local ? 'disable' : 'require'));
        $pdo = new PDO($dsn, isset($p['user']) ? urldecode($p['user']) : null, isset($p['pass']) ? urldecode($p['pass']) : null, $opts);
        $pdo->exec("SET TIME ZONE 'UTC'");
        return $pdo;
    }

    $path = $CONFIG['db_path'];
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
    $pdo = new PDO('sqlite:' . $path, null, null, $opts);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');
    return $pdo;
}

/** Shared PDO connection; creates, updates and seeds the database when needed. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $pdo = db_connect();

    // Fast path: one query per request once the database is up to date.
    try {
        $ver = $pdo->query("SELECT value FROM settings WHERE key = 'schema_version'")->fetchColumn();
    } catch (PDOException) {
        $ver = false;
    }
    if ($ver !== SCHEMA_VERSION) {
        db_setup($pdo);
    }
    return $pdo;
}

/** Create/update tables and fill in content. On Postgres, a lock stops two first visitors from doing it twice. */
function db_setup(PDO $pdo): void
{
    $pg = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
    if ($pg) {
        $pdo->query('SELECT pg_advisory_lock(7317)');
        try {
            if ($pdo->query("SELECT value FROM settings WHERE key = 'schema_version'")->fetchColumn() === SCHEMA_VERSION) {
                $pdo->query('SELECT pg_advisory_unlock(7317)');
                return;
            }
        } catch (PDOException) {
            // first run: tables don't exist yet
        }
    }
    try {
        migrate($pdo);
        require_once __DIR__ . '/seed.php';
        if (!(int)$pdo->query('SELECT COUNT(*) FROM texts')->fetchColumn()) {
            seed($pdo);
        }
        // After a website update: add any new default texts/settings (once per version)
        seed_defaults($pdo);
        $pdo->prepare("INSERT INTO settings(key, value) VALUES('schema_version', ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value")->execute([SCHEMA_VERSION]);
    } finally {
        if ($pg) $pdo->query('SELECT pg_advisory_unlock(7317)');
    }
}

function migrate(PDO $pdo): void
{
    $pg = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql';
    $id = $pg ? 'SERIAL PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
    $l = array_keys(LANGS);
    $cols = fn(string $f) => implode(', ', array_map(fn($x) => "{$f}_{$x} TEXT NOT NULL DEFAULT ''", $l));
    $now = "TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP";

    $sql = "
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
        id     $id,
        sort   INTEGER NOT NULL DEFAULT 0,
        active INTEGER NOT NULL DEFAULT 1,
        {$cols('eyebrow')}, {$cols('title')}, {$cols('descr')}
    );
    CREATE TABLE IF NOT EXISTS services (
        id          $id,
        category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE CASCADE,
        sort        INTEGER NOT NULL DEFAULT 0,
        active      INTEGER NOT NULL DEFAULT 1,
        price       TEXT NOT NULL DEFAULT '',
        duration    INTEGER,
        {$cols('name')}, {$cols('note')}
    );
    CREATE TABLE IF NOT EXISTS gallery (
        id         $id,
        file       TEXT NOT NULL,
        thumb      TEXT NOT NULL DEFAULT '',
        alt        TEXT NOT NULL DEFAULT '',
        sort       INTEGER NOT NULL DEFAULT 0,
        visible    INTEGER NOT NULL DEFAULT 1,
        created_at $now
    );
    CREATE TABLE IF NOT EXISTS hours (
        day    INTEGER PRIMARY KEY,  -- 1 = Monday … 7 = Sunday
        open   TEXT NOT NULL DEFAULT '09:00',
        close  TEXT NOT NULL DEFAULT '17:00',
        closed INTEGER NOT NULL DEFAULT 0
    );
    CREATE TABLE IF NOT EXISTS closures (
        id        $id,
        date_from TEXT NOT NULL,
        date_to   TEXT NOT NULL,
        reason    TEXT NOT NULL DEFAULT ''
    );
    CREATE TABLE IF NOT EXISTS reviews (
        id         $id,
        name       TEXT NOT NULL,
        text       TEXT NOT NULL,
        rating     INTEGER NOT NULL DEFAULT 5,
        source     TEXT NOT NULL DEFAULT '',
        sort       INTEGER NOT NULL DEFAULT 0,
        visible    INTEGER NOT NULL DEFAULT 1,
        created_at $now
    );
    CREATE TABLE IF NOT EXISTS users (
        id            $id,
        username      TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        created_at    $now
    );
    CREATE TABLE IF NOT EXISTS login_attempts (
        ip TEXT NOT NULL,
        at INTEGER NOT NULL
    );
    -- Admin login sessions (kept in the database so they work on serverless hosting too)
    CREATE TABLE IF NOT EXISTS sessions (
        id   TEXT PRIMARY KEY,
        data TEXT NOT NULL DEFAULT '',
        at   INTEGER NOT NULL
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
    ";
    if ($pg) {
        // Postgres can't add CURRENT_TIMESTAMP to a TEXT column directly
        $sql = str_replace('DEFAULT CURRENT_TIMESTAMP', "DEFAULT (to_char(now() AT TIME ZONE 'UTC', 'YYYY-MM-DD HH24:MI:SS'))", $sql);
        $sql = preg_replace('/--[^\n]*/', '', $sql);
    }
    $pdo->exec($sql);
}

/* ---------- Sessions in the database ---------- */

final class DbSessionHandler implements SessionHandlerInterface
{
    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }

    public function read(string $id): string|false
    {
        $st = db()->prepare('SELECT data FROM sessions WHERE id = ? AND at > ?');
        $st->execute([$id, time() - 86400]);
        $d = $st->fetchColumn();
        return $d === false ? '' : (string)base64_decode((string)$d);
    }

    public function write(string $id, string $data): bool
    {
        db()->prepare('INSERT INTO sessions(id, data, at) VALUES(?, ?, ?) ON CONFLICT(id) DO UPDATE SET data = excluded.data, at = excluded.at')
            ->execute([$id, base64_encode($data), time()]);
        return true;
    }

    public function destroy(string $id): bool
    {
        db()->prepare('DELETE FROM sessions WHERE id = ?')->execute([$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $st = db()->prepare('DELETE FROM sessions WHERE at < ?');
        $st->execute([time() - max($max_lifetime, 86400)]);
        return $st->rowCount();
    }
}
