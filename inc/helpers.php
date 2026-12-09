<?php
declare(strict_types=1);

/* ---------- Output ---------- */

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape, then turn line breaks into <br>. */
function nl(?string $s): string
{
    return nl2br(e($s), false);
}

function asset(string $path): string
{
    $file = ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return $path . '?v=' . $v;
}

function fill(string $tpl, array $vars): string
{
    return strtr($tpl, array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($vars)), array_values($vars)));
}

/** True while tools/build-preview.php renders the static Vercel preview. */
function is_preview(): bool
{
    return defined('PREVIEW_MODE');
}

/* ---------- URLs ---------- */

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Base address of the website without trailing slash, e.g. https://mmhairdesign.nl */
function site_url(): string
{
    global $CONFIG;
    $u = rtrim((string)($CONFIG['site_url'] ?? ''), '/');
    if ($u !== '') return $u;
    $host = preg_replace('/[^a-z0-9.:-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if (str_ends_with($dir, '/admin')) $dir = substr($dir, 0, -6);
    return (is_https() ? 'https' : 'http') . '://' . $host . $dir;
}

/** Absolute URL for a path inside the site (e.g. uploads/x.jpg → https://…/uploads/x.jpg). */
function abs_url(string $path = ''): string
{
    if (preg_match('~^https?://~i', $path)) return $path;
    return site_url() . '/' . ltrim($path, '/');
}

/** Language-specific page address used by Google (canonical / hreflang / sitemap). */
function page_url(string $lang): string
{
    return site_url() . '/?lang=' . $lang;
}

/** Link for the language switcher. */
function lang_url(string $lang): string
{
    if (is_preview()) return $lang === START_LANG ? '/' : '/' . $lang;
    return '?lang=' . $lang;
}

/**
 * URL for an uploaded photo. Normally a relative path; in the Vercel preview, photos that
 * are not in the repo are loaded from the live website instead.
 */
function media_url(?string $path): string
{
    $path = (string)$path;
    if ($path === '' || preg_match('~^https?://~i', $path)) return $path;
    if (!is_file(ROOT . '/' . ltrim($path, '/'))) {
        global $CONFIG;
        $base = is_preview() ? PREVIEW_MEDIA_BASE : (string)($CONFIG['media_fallback'] ?? '');
        if ($base !== '' && rtrim($base, '/') !== site_url()) return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
    return $path;
}

/* ---------- Settings ---------- */

function settings_all(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = db()->query('SELECT key, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return array_key_exists($key, $all) ? (string)$all[$key] : $default;
}

function set_setting(string $key, string $value): void
{
    $st = db()->prepare('INSERT INTO settings(key, value) VALUES(?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
    $st->execute([$key, $value]);
    settings_all(true);
}

/* ---------- Language ---------- */

function current_lang(): string
{
    static $lang = null;
    if (is_preview()) return $GLOBALS['PREVIEW_LANG'] ?? START_LANG;
    if ($lang) return $lang;

    $q = $_GET['lang'] ?? null;
    if ($q && isset(LANGS[$q])) {
        $lang = $q;
        if (!headers_sent()) {
            setcookie('lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        }
        return $lang;
    }
    $c = $_COOKIE['lang'] ?? null;
    if ($c && isset(LANGS[$c])) return $lang = $c;

    return $lang = START_LANG;
}

function texts_for(string $lang): array
{
    static $cache = [];
    if (!isset($cache[$lang])) {
        $st = db()->prepare('SELECT key, value FROM texts WHERE lang = ?');
        $st->execute([$lang]);
        $cache[$lang] = $st->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $cache[$lang];
}

/** Translated CMS text for the current language, falling back to the default language. */
function t(string $key, ?string $lang = null): string
{
    $lang ??= current_lang();
    $v = texts_for($lang)[$key] ?? '';
    if ($v === '' && $lang !== DEFAULT_LANG) {
        $v = texts_for(DEFAULT_LANG)[$key] ?? '';
    }
    return $v;
}

/** Translated column from a row (e.g. tl($cat, 'title') reads title_nl / title_en …). */
function tl(array $row, string $field, ?string $lang = null): string
{
    $lang ??= current_lang();
    $v = $row["{$field}_{$lang}"] ?? '';
    return $v !== '' ? $v : (string)($row["{$field}_" . DEFAULT_LANG] ?? '');
}

/** Split a multi-line CMS text into its non-empty lines. */
function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', explode("\n", $text)), fn($l) => $l !== ''));
}

function day_name(int $day, ?string $lang = null): string
{
    return t('day_' . $day, $lang);
}

function month_names(string $lang): array
{
    return [
        'nl' => ['januari','februari','maart','april','mei','juni','juli','augustus','september','oktober','november','december'],
        'en' => ['January','February','March','April','May','June','July','August','September','October','November','December'],
        'pl' => ['stycznia','lutego','marca','kwietnia','maja','czerwca','lipca','sierpnia','września','października','listopada','grudnia'],
    ][$lang] ?? [];
}

function format_date(string $ymd, ?string $lang = null): string
{
    $lang ??= current_lang();
    $ts = strtotime($ymd);
    if (!$ts) return $ymd;
    $m = month_names($lang)[(int)date('n', $ts) - 1] ?? date('F', $ts);
    return day_name((int)date('N', $ts), $lang) . ' ' . date('j', $ts) . ' ' . $m . ' ' . date('Y', $ts);
}

/**
 * "From" price for a category card: the (lowest) price of the first treatment that has a price,
 * e.g. "Knippen €35–50" → "€ 35". Small extras further down the list (fringe, beard…) don't count.
 */
function lowest_price(array $services): string
{
    $min = null;
    foreach ($services as $s) {
        if (preg_match('/(\d+(?:[.,]\d{1,2})?)/', (string)$s['price'], $m)) {
            $v = (float)str_replace(',', '.', $m[1]);
            if ($v > 0) { $min = $v; break; }
        }
    }
    if ($min === null) return '';
    return '€ ' . (floor($min) == $min ? (string)(int)$min : number_format($min, 2, ',', '.'));
}

/* ---------- Opening hours ---------- */

function hours_all(): array
{
    static $h = null;
    if ($h === null) {
        $h = [];
        foreach (db()->query('SELECT * FROM hours ORDER BY day') as $r) {
            $h[(int)$r['day']] = $r;
        }
    }
    return $h;
}

function closures_upcoming(): array
{
    $st = db()->prepare('SELECT * FROM closures WHERE date_to >= ? ORDER BY date_from');
    $st->execute([date('Y-m-d')]);
    return $st->fetchAll();
}

function is_closed_date(string $ymd): bool
{
    $st = db()->prepare('SELECT 1 FROM closures WHERE ? BETWEEN date_from AND date_to LIMIT 1');
    $st->execute([$ymd]);
    if ($st->fetchColumn()) return true;
    $h = hours_all()[(int)date('N', strtotime($ymd))] ?? null;
    return !$h || (int)$h['closed'] === 1;
}

/**
 * Current open/closed status as a ready-to-show sentence, e.g. "Nu open · tot 18:00".
 * Returns ['open' => bool, 'text' => string] or null when no opening day is found in the next 2 weeks.
 * (The website also recalculates this in the browser, so a cached page never shows an old status.)
 */
function open_status(?string $lang = null, ?int $now = null): ?array
{
    $lang ??= current_lang();
    $now ??= time();
    $hours = hours_all();
    for ($i = 0; $i <= 14; $i++) {
        $ymd = date('Y-m-d', strtotime("+$i days", $now));
        if (is_closed_date($ymd)) continue;
        $h = $hours[(int)date('N', strtotime($ymd))];
        $open = strtotime("$ymd {$h['open']}");
        $close = strtotime("$ymd {$h['close']}");
        if ($i === 0) {
            if ($now >= $open && $now < $close) return ['open' => true, 'text' => fill(t('open_now', $lang), ['time' => $h['close']])];
            if ($now < $open) return ['open' => false, 'text' => fill(t('open_later', $lang), ['time' => $h['open']])];
            continue;
        }
        if ($i === 1) return ['open' => false, 'text' => fill(t('open_tomorrow', $lang), ['time' => $h['open']])];
        // a week or more away: add the date so "Thursday" can't be mistaken for this week's Thursday
        $day = $i >= 7 ? preg_replace('/ \d{4}$/', '', format_date($ymd, $lang)) : day_name((int)date('N', strtotime($ymd)), $lang);
        if ($lang !== 'en') $day = mb_strtolower($day);
        return ['open' => false, 'text' => fill(t('open_on_day', $lang), ['day' => $day, 'time' => $h['open']])];
    }
    return null;
}

/* ---------- Security ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        exit('Session expired. Please go back, reload the page and try again.');
    }
}

function client_ip(): string
{
    // On Vercel every request comes in through Vercel's proxy, which puts the real visitor address here
    if (ON_VERCEL && !empty($_SERVER['HTTP_X_REAL_IP'])) return substr((string)$_SERVER['HTTP_X_REAL_IP'], 0, 45);
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/* ---------- Flow ---------- */

/** Photo uploads are sent one by one from the browser (admin.js); they get JSON instead of a redirect. */
function is_ajax(): bool
{
    return ($_POST['ajax'] ?? '') === '1';
}

function redirect(string $url): never
{
    if (is_ajax()) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'to' => $url]);
        exit;
    }
    header('Location: ' . $url);
    exit;
}

function flash(string $msg, string $type = 'ok'): void
{
    if (!in_array([$type, $msg], $_SESSION['flash'] ?? [], true)) {
        $_SESSION['flash'][] = [$type, $msg];
    }
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Fonts: served from our own server when available ---------- */

/** The two website fonts and the weights/styles the design uses. */
const SITE_FONTS = [
    'Libre Baskerville' => ['match' => 'librebaskerville', 'range' => '400 700', 'use' => ['400 normal', '700 normal', '400 italic'],
                            'google' => 'family=Libre+Baskerville:ital,wght@0,400;0,700;1,400'],
    'Raleway'           => ['match' => 'raleway',          'range' => '100 900', 'use' => ['300 normal', '400 normal', '500 normal', '600 normal'],
                            'google' => 'family=Raleway:wght@300;400;500;600'],
];

/**
 * Looks in assets/fonts/ for font files (from Google Fonts, google-webfonts-helper or Fontsource)
 * and builds @font-face rules for them. Families without local files are loaded from Google Fonts,
 * so the design never breaks.
 * @return array{css: string, local: string[], google: string}
 */
function site_fonts(): array
{
    static $out = null;
    if ($out !== null) return $out;
    $dir = ROOT . '/assets/fonts';
    $words = ['extralight' => 200, 'ultralight' => 200, 'semibold' => 600, 'demibold' => 600, 'extrabold' => 800, 'ultrabold' => 800,
              'thin' => 100, 'light' => 300, 'regular' => 400, 'normal' => 400, 'book' => 400, 'medium' => 500, 'bold' => 700, 'black' => 900, 'heavy' => 900];
    $prio = ['woff2' => 0, 'woff' => 1, 'ttf' => 2, 'otf' => 3];
    $fmt = ['woff2' => 'woff2', 'woff' => 'woff', 'ttf' => 'truetype', 'otf' => 'opentype'];
    $ranges = [
        'latin'     => 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD',
        'latin-ext' => 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF',
    ];

    $faces = []; // family|style|weight => [subset => [ext => file]]
    foreach (is_dir($dir) ? scandir($dir) : [] as $file) {
        $n = strtolower($file);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!isset($prio[$ext])) continue;
        $subset = 'all';
        if (!str_contains($n, 'latin_latin-ext')) {
            if (str_contains($n, 'latin-ext')) $subset = 'latin-ext';
            elseif (preg_match('/[-_]latin[-_]/', $n)) $subset = 'latin';
            elseif (preg_match('/[-_](cyrillic|greek|vietnamese)/', $n)) continue;
        }
        $family = null;
        foreach (SITE_FONTS as $fam => $def) if (str_contains(str_replace(['-', '_', ' '], '', $n), $def['match'])) $family = $fam;
        if (!$family) continue;
        $style = str_contains($n, 'italic') ? 'italic' : 'normal';
        $base = preg_replace('/\.[a-z0-9]+$/', '', $n);
        if (preg_match('/\[wght\]|variable|[-_]vf\b/', $base)) {
            $weight = 'var';
        } elseif (preg_match('/(?:^|[-_ ])([1-9]00)(?=$|[-_ ]|italic|normal)/', $base, $m)) {
            $weight = (int)$m[1];
        } else {
            $weight = 400;
            foreach ($words as $w => $num) if (preg_match('/(?:^|[-_ ])' . $w . '(?=$|[-_ ]|italic)/', $base) || str_contains($base, '-' . $w)) { $weight = $num; break; }
        }
        $faces["$family|$style|$weight"][$subset][$ext] = $file;
    }

    $css = '';
    $local = [];
    foreach (SITE_FONTS as $family => $def) {
        $have = false;
        foreach (['normal', 'italic'] as $style) {
            $needed = array_filter($def['use'], fn($u) => str_ends_with($u, $style));
            if (!$needed) continue;
            $variable = $faces["$family|$style|var"] ?? null;
            $list = $variable ? ['var' => $variable] : [];
            if (!$variable) foreach ($needed as $u) { $w = (int)$u; if (isset($faces["$family|$style|$w"])) $list[$w] = $faces["$family|$style|$w"]; }
            foreach ($list as $w => $subsets) {
                if (isset($subsets['all'])) $subsets = ['all' => $subsets['all']];
                foreach ($subsets as $subset => $files) {
                    uksort($files, fn($x, $y) => $prio[$x] <=> $prio[$y]);
                    $src = implode(', ', array_map(fn($ext, $f) => "url('assets/fonts/" . rawurlencode($f) . "') format('{$fmt[$ext]}')", array_keys($files), $files));
                    $weight = $w === 'var' ? $def['range'] : $w;
                    $range = isset($ranges[$subset]) ? ';unicode-range:' . $ranges[$subset] : '';
                    $css .= "@font-face{font-family:'$family';font-style:$style;font-weight:$weight;font-display:swap;src:$src$range}\n";
                    $have = true;
                }
            }
        }
        if ($have) $local[] = $family;
    }
    $missing = array_diff(array_keys(SITE_FONTS), $local);
    $google = $missing ? 'https://fonts.googleapis.com/css2?' . implode('&', array_map(fn($f) => SITE_FONTS[$f]['google'], $missing)) . '&display=swap' : '';
    return $out = ['css' => $css, 'local' => $local, 'google' => $google];
}

/* ---------- Link preview (WhatsApp, Facebook, Google…) ---------- */

/**
 * Returns the 1200×630 image used when the website link is shared.
 * Uses the custom share image from Settings, otherwise crops the top photo automatically
 * (only on hosting with the GD image library; otherwise the photo itself is used).
 * @return array{url: string, w: int, h: int}|null
 */
function share_image(): ?array
{
    $src = setting('share_image')
        ?: setting('hero_image')
        ?: (string)db()->query('SELECT file FROM gallery WHERE visible = 1 ORDER BY sort, id LIMIT 1')->fetchColumn();
    if ($src === '') return null;

    $path = ROOT . '/' . ltrim($src, '/');
    if (preg_match('~^https?://~i', $src) || !is_file($path) || !function_exists('imagecreatefromstring') || !is_writable(UPLOAD_DIR)) {
        return ['url' => abs_url(media_url($src)), 'w' => 0, 'h' => 0];
    }
    $name = 'share_' . substr(md5($src . '|' . filemtime($path)), 0, 12) . '.jpg';
    $dest = UPLOAD_DIR . '/' . $name;
    if (!is_file($dest)) {
        try {
            make_cover_image($path, $dest, 1200, 630);
            foreach (glob(UPLOAD_DIR . '/share_*.jpg') ?: [] as $old) {
                if ($old !== $dest) @unlink($old);
            }
        } catch (Throwable) {
            return ['url' => abs_url($src), 'w' => 0, 'h' => 0];
        }
    }
    return ['url' => abs_url(UPLOAD_URL . '/' . $name), 'w' => 1200, 'h' => 630];
}

/** Crop + resize an image to exactly $w×$h ("cover"), keeping the upper-middle part. */
function make_cover_image(string $srcPath, string $dest, int $w, int $h): void
{
    $info = @getimagesize($srcPath);
    $src = $info ? @imagecreatefromstring(file_get_contents($srcPath)) : false;
    if (!$src) throw new RuntimeException('Could not read image.');
    $src = fix_orientation($src, $srcPath, $info[2]);
    $sw = imagesx($src); $sh = imagesy($src);
    $scale = max($w / $sw, $h / $sh);
    $cw = (int)round($w / $scale); $ch = (int)round($h / $scale);
    $cx = (int)round(($sw - $cw) / 2);
    $cy = (int)round(max(0, min($sh - $ch, $sh * 0.38 - $ch / 2)));
    $dst = imagecreatetruecolor($w, $h);
    imagecopyresampled($dst, $src, 0, 0, $cx, $cy, $w, $h, $cw, $ch);
    if (!is_dir(dirname($dest))) mkdir(dirname($dest), 0775, true);
    imagejpeg($dst, $dest, 82);
    imagedestroy($src); imagedestroy($dst);
}

/* ---------- Images ---------- */

/**
 * Validate an uploaded image and store it (max $max px) plus a small preview version.
 * Without the GD library (Vercel), the browser already resized the photo and sends the
 * preview version as $thumbFile.
 * Returns [file, thumb] (path or URL), or throws on failure.
 */
function store_image(array $f, int $max = 2000, int $thumb = 700, ?array $thumbFile = null): array
{
    $ext = check_image_upload($f);
    $base = 'img_' . date('Ymd') . '_' . bin2hex(random_bytes(5));

    if (!function_exists('imagecreatefromstring')) {
        $full = save_image_bytes("$base.$ext", (string)file_get_contents($f['tmp_name']), $ext);
        $th = '';
        if ($thumbFile && ($thumbFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            try {
                $text = check_image_upload($thumbFile);
                $th = save_image_bytes("{$base}_t.$text", (string)file_get_contents($thumbFile['tmp_name']), $text);
            } catch (Throwable) {
                $th = '';
            }
        }
        return [$full, $th];
    }

    $info = getimagesize($f['tmp_name']);
    $src = imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$src) throw new RuntimeException('Could not read this image.');
    $src = fix_orientation($src, $f['tmp_name'], $info[2]);

    $full = save_image_bytes("$base.$ext", gd_encode($src, $max, $ext), $ext);
    $th   = save_image_bytes("{$base}_t.$ext", gd_encode($src, $thumb, $ext), $ext);
    imagedestroy($src);
    return [$full, $th];
}

/** Checks size and type of an uploaded image; returns its extension. */
function check_image_upload(array $f): string
{
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException(($f['error'] ?? 0) === UPLOAD_ERR_NO_FILE ? 'Choose a photo first.' : 'Upload failed (code ' . ($f['error'] ?? '?') . ').');
    }
    if ($f['size'] > 15 * 1024 * 1024) {
        throw new RuntimeException('File is larger than 15 MB.');
    }
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
    }
    return $types[$info[2]];
}

function fix_orientation(GdImage $img, string $path, int $type): GdImage
{
    if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) return $img;
    $exif = @exif_read_data($path);
    $o = (int)($exif['Orientation'] ?? 1);
    $deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    return $deg ? imagerotate($img, $deg, 0) : $img;
}

/** Resize to fit within $max px and return the encoded file contents. */
function gd_encode(GdImage $src, int $max, string $ext): string
{
    $w = imagesx($src); $h = imagesy($src);
    $scale = min(1, $max / max($w, $h));
    $nw = (int)round($w * $scale); $nh = (int)round($h * $scale);
    $dst = imagecreatetruecolor($nw, $nh);
    if ($ext !== 'jpg') {
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
    }
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    ob_start();
    match ($ext) {
        'jpg'  => imagejpeg($dst, null, 84),
        'png'  => imagepng($dst, null, 7),
        'webp' => imagewebp($dst, null, 82),
    };
    imagedestroy($dst);
    return (string)ob_get_clean();
}

function resize_save(GdImage $src, int $max, string $dest, string $ext): string
{
    file_put_contents($dest, gd_encode($src, $max, $ext));
    return $dest;
}

function delete_upload(string $rel): void
{
    if ($rel === '') return;
    if (is_blob_url($rel)) { blob_delete([$rel]); return; }
    if (!str_starts_with($rel, UPLOAD_URL . '/')) return;
    $path = ROOT . '/' . $rel;
    if (is_file($path)) @unlink($path);
}
