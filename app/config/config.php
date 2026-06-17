<?php
// ============================================================
//  app/config/config.php  —  Bootstrap + DB Helpers
// ============================================================

define('ROOT_PATH',   dirname(__DIR__, 2));
define('APP_PATH',    ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/assets/uploads');

// ── Load .env ─────────────────────────────────────────────
$envFile = ROOT_PATH . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }
}

// ── Session ───────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_name($_ENV['SESSION_NAME'] ?? 'agency_session');
    session_start();
}

// ── Constants ─────────────────────────────────────────────
define('APP_NAME',     $_ENV['APP_NAME']       ?? 'Agency SaaS');
define('APP_URL',      rtrim($_ENV['APP_URL']   ?? 'http://localhost/agency-saas-v2/public', '/'));
define('CURRENCY_SYM', $_ENV['CURRENCY_SYMBOL'] ?? '$');
define('APP_DEBUG',   ($_ENV['APP_DEBUG']       ?? 'true') === 'true');

if (APP_DEBUG) { ini_set('display_errors', 1); error_reporting(E_ALL); }
else           { ini_set('display_errors', 0); error_reporting(0); }

// ── Autoload ──────────────────────────────────────────────
$composerAutoload = ROOT_PATH . '/vendor/autoload.php';
if (file_exists($composerAutoload)) require_once $composerAutoload;

require_once APP_PATH . '/config/db.php';
require_once APP_PATH . '/helpers/auth.php';
require_once APP_PATH . '/helpers/functions.php';

// ════════════════════════════════════════════════════════════
//  DATABASE HELPER FUNCTIONS  (used in every page)
// ════════════════════════════════════════════════════════════

/**
 * db1() — fetch a single row
 * @param string $sql
 * @param array  $params
 * @return array|null
 */
function db1(string $sql, array $params = []): ?array
{
    $stmt = Database::connect()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * dbq() — fetch all rows
 * @param string $sql
 * @param array  $params
 * @return array
 */
function dbq(string $sql, array $params = []): array
{
    $stmt = Database::connect()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * dbx() — execute INSERT / UPDATE / DELETE
 * @return int  last insert id (or 0 for UPDATE/DELETE)
 */
function dbx(string $sql, array $params = []): int
{
    $db   = Database::connect();
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return (int) $db->lastInsertId();
}

/**
 * getSetting() — read from settings table
 */
function getSetting(string $key, string $default = ''): string
{
    $row = db1('SELECT setting_value FROM settings WHERE setting_key=?', [$key]);
    return $row['setting_value'] ?? $default;
}

/**
 * userInitials() — first letters of current user name
 */
function userInitials(): string
{
    $name  = $_SESSION['user_name'] ?? 'A';
    $parts = explode(' ', $name);
    $init  = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $init .= strtoupper(substr($parts[1], 0, 1));
    return $init;
}

/**
 * timeAgo() — human diff e.g. "3 min ago"
 */
function timeAgo(?string $datetime): string
{
    if (!$datetime) return '—';
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff/60).' min ago';
    if ($diff < 86400)  return floor($diff/3600).' hr ago';
    if ($diff < 604800) return floor($diff/86400).' days ago';
    return date('d M Y', strtotime($datetime));
}

/**
 * truncate()
 */
function truncate(string $str, int $len = 40): string
{
    return mb_strlen($str) > $len ? mb_substr($str, 0, $len) . '…' : $str;
}

/**
 * flash() — get & clear session flash
 */
function flash(string $key): ?string
{
    $val = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $val;
}

/**
 * setFlash()
 */
function setFlash(string $key, string $msg): void
{
    $_SESSION['flash'][$key] = $msg;
}
