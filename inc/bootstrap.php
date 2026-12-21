<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$cfgFile = ROOT . '/config.php';
if (!is_file($cfgFile)) {
    http_response_code(503);
    exit('Chybí config.php (zkopírujte config.example.php a upravte ho).');
}
$CFG = require $cfgFile;
date_default_timezone_set('Europe/Prague');
mb_internal_encoding('UTF-8');

if (!empty($CFG['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('qt_sess');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ---------- DB ----------
function cfg(string $k, $default = null)
{
    global $CFG;
    return $CFG[$k] ?? $default;
}

function db_driver(): string
{
    return cfg('db')['driver'] ?? 'mysql';
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $c = cfg('db');
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
    if (($c['driver'] ?? 'mysql') === 'sqlite') {
        $pdo = new PDO('sqlite:' . $c['path'], null, null, $opt);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $pdo = new PDO('mysql:host=' . $c['host'] . ';dbname=' . $c['name'] . ';charset=utf8mb4', $c['user'], $c['pass'], $opt);
    }
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st;
}
function q_all(string $sql, array $p = []): array
{
    return q($sql, $p)->fetchAll();
}
function q_one(string $sql, array $p = []): ?array
{
    $r = q($sql, $p)->fetch();
    return $r ?: null;
}
function q_val(string $sql, array $p = [])
{
    $r = q($sql, $p)->fetchColumn();
    return $r === false ? null : $r;
}

// ---------- Helpers ----------
function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base(): string
{
    $b = (string) cfg('base_url', '');
    if ($b === 'auto') {
        $d = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
        $b = (string) preg_replace('~/admin$~', '', $d);
    }
    return rtrim($b, '/');
}

function url(string $path = '/'): string
{
    return base() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $f = ROOT . '/assets/' . ltrim($path, '/');
    return url('assets/' . ltrim($path, '/')) . (is_file($f) ? '?v=' . filemtime($f) : '');
}

function redirect(string $to, int $code = 302): never
{
    header('Location: ' . $to, true, $code);
    exit;
}

function slugify(string $s): string
{
    $s = mb_strtolower($s);
    $s = strtr($s, [
        'á' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ň' => 'n', 'ó' => 'o', 'ř' => 'r',
        'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u', 'ý' => 'y', 'ž' => 'z', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ł' => 'l',
    ]);
    $s = preg_replace('~[^a-z0-9]+~', '-', $s);
    return trim($s, '-') ?: 'polozka';
}

function unique_slug(string $table, string $base, ?int $exceptId = null): string
{
    $slug = $base = slugify($base);
    $i = 2;
    while (q_val("SELECT id FROM $table WHERE slug = ?" . ($exceptId ? ' AND id <> ' . (int) $exceptId : ''), [$slug])) {
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

function plural(int $n, string $one, string $few, string $many): string
{
    return $n . ' ' . ($n === 1 ? $one : ($n >= 2 && $n <= 4 ? $few : $many));
}

function fmt_date(?string $d, bool $time = false): string
{
    if (!$d) {
        return '';
    }
    $t = strtotime($d);
    return date($time ? 'j. n. Y H:i' : 'j. n. Y', $t);
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

// ---------- Nastavení ----------
function settings_all(): array
{
    static $s = null;
    if ($s === null) {
        $s = [];
        try {
            foreach (q_all('SELECT k, v FROM settings') as $r) {
                $s[$r['k']] = $r['v'];
            }
        } catch (Throwable $e) {
            $s = [];
        }
    }
    return $s;
}
function setting(string $k, string $default = ''): string
{
    $s = settings_all();
    return isset($s[$k]) && $s[$k] !== '' ? $s[$k] : $default;
}
function setting_save(string $k, string $v): void
{
    if (db_driver() === 'sqlite') {
        q('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', [$k, $v]);
    } else {
        q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
    }
}
function lines(string $text): array
{
    return array_values(array_filter(array_map('trim', preg_split('~\R~', $text)), fn($l) => $l !== ''));
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Neplatný bezpečnostní token. Obnovte stránku a zkuste to znovu.');
    }
}

// ---------- Flash ----------
function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = [$type, $msg];
}
function flash_pull(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---------- Košík poptávky ----------
function cart(): array
{
    return $_SESSION['cart'] ?? [];
}
function cart_count(): int
{
    return count(cart());
}
function cart_items(): array
{
    $c = cart();
    if (!$c) {
        return [];
    }
    $ids = array_map('intval', array_keys($c));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = q_all("SELECT id, name, slug, image, unit, code, params FROM products WHERE active = 1 AND id IN ($in)", $ids);
    foreach ($rows as &$r) {
        $r['qty'] = $c[$r['id']] ?? 1;
    }
    return $rows;
}

// ---------- Obrázky ----------
function img_url(?string $f): string
{
    return $f ? url('uploads/' . rawurlencode($f)) : asset('img/placeholder.svg');
}

function save_upload(string $field): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Soubor se nepodařilo nahrát (max. 5 MB).');
    }
    $info = @getimagesize($f['tmp_name']);
    $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
    if (!$ext) {
        throw new RuntimeException('Povolené jsou pouze obrázky JPG, PNG a WebP.');
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/uploads/' . $name)) {
        throw new RuntimeException('Soubor se nepodařilo uložit.');
    }
    return $name;
}

/** Fotku produktu zmenší a doplní na bílý čtverec. Bez knihovny GD ponechá originál. */
function square_image(string $name): string
{
    $path = ROOT . '/uploads/' . $name;
    if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
        return $name;
    }
    $info = @getimagesize($path);
    if (!$info || $info[0] * $info[1] > 30000000) {
        return $name;
    }
    $src = @imagecreatefromstring((string) file_get_contents($path));
    if (!$src) {
        return $name;
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $side = min(900, max($w, $h));
    $k = $side / max($w, $h);
    $dst = imagecreatetruecolor($side, $side);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, (int) (($side - $w * $k) / 2), (int) (($side - $h * $k) / 2), 0, 0, (int) ($w * $k), (int) ($h * $k), $w, $h);
    $new = bin2hex(random_bytes(10)) . '.webp';
    if (!imagewebp($dst, ROOT . '/uploads/' . $new, 84)) {
        return $name;
    }
    @unlink($path);
    return $new;
}

function delete_upload(?string $f): void
{
    // obrázek sdílený více záznamy nemažeme
    if ($f && preg_match('~^[a-f0-9]{20}\.(jpg|png|webp)$~', $f)
        && (int) q_val('SELECT (SELECT COUNT(*) FROM products WHERE image = ?) + (SELECT COUNT(*) FROM news WHERE image = ?)', [$f, $f]) <= 1) {
        @unlink(ROOT . '/uploads/' . $f);
    }
}

// ---------- E-mail ----------
function rate_hit(string $key, int $max, int $windowSec): bool
{
    // true = limit překročen
    $since = date('Y-m-d H:i:s', time() - $windowSec);
    q('DELETE FROM rate_log WHERE created < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $n = (int) q_val('SELECT COUNT(*) FROM rate_log WHERE k = ? AND created >= ?', [$key, $since]);
    return $n >= $max;
}
function rate_add(string $key): void
{
    q('INSERT INTO rate_log (k, created) VALUES (?, ?)', [$key, date('Y-m-d H:i:s')]);
}

// ---------- Ukázkový režim (návrh před předáním): nezaindexovat, neposílat e-maily ----------
if (PHP_SAPI !== 'cli' && cfg('demo')) {
    header('X-Robots-Tag: noindex, nofollow');
}

// ---------- Parametry produktů ----------
function param_map(?string $params): array
{
    $m = [];
    foreach (lines((string) $params) as $l) {
        [$k, $v] = array_pad(explode(':', $l, 2), 2, '');
        if (trim($v) !== '') {
            $m[trim($k)] = trim($v);
        }
    }
    return $m;
}

/** Krátké štítky na kartu produktu. */
function spec_chips(?string $params): array
{
    $m = param_map($params);
    $c = [];
    if (isset($m['Počet vrstev'])) {
        $n = (int) $m['Počet vrstev'];
        $c[] = $n ? plural($n, 'vrstva', 'vrstvy', 'vrstev') : $m['Počet vrstev'];
    }
    foreach (['Návin', 'Rozměr'] as $k) {
        if (isset($m[$k])) {
            $c[] = str_replace('x', '×', $m[$k]);
        }
    }
    if (isset($m['Kusů v balení'])) {
        $c[] = $m['Kusů v balení'] . ' ks v bal.';
    }
    if (isset($m['Rolí v balení'])) {
        $c[] = $m['Rolí v balení'] . ' rolí v bal.';
    }
    return $c;
}

function int_param(array $m, string $k): int
{
    return isset($m[$k]) ? (int) preg_replace('~[^0-9]~', '', $m[$k]) : 0;
}

require __DIR__ . '/mail.php';
