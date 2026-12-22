<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
$configFile = ROOT . '/config.php';
if (!is_file($configFile)) {
    // Chưa cài đặt -> chuyển sang trình cài đặt (kiểu WordPress).
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    header('Location: ' . $dir . '/install.php');
    exit;
}
$GLOBALS['CONFIG'] = require $configFile;
date_default_timezone_set($GLOBALS['CONFIG']['timezone'] ?? 'Asia/Ho_Chi_Minh');

require __DIR__ . '/helpers.php';

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params([
    'lifetime' => 0, 'path' => (base_path() ?: '/'), 'httponly' => true,
    'samesite' => 'Lax', 'secure' => $https,
]);
session_name('laublog_session');
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $c = $GLOBALS['CONFIG']['db'];
    if (($c['driver'] ?? 'sqlite') === 'mysql') {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $c['host'], (int)($c['port'] ?? 3306), $c['name']);
        $pdo = new PDO($dsn, $c['user'], $c['pass']);
    } else {
        $pdo = new PDO('sqlite:' . ROOT . '/' . ltrim((string)$c['path'], '/'));
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}

function setting(string $key, string $default = ''): string {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT skey, svalue FROM settings') as $r) $cache[$r['skey']] = $r['svalue'];
        } catch (Throwable) { /* bảng chưa có */ }
    }
    return (string)($cache[$key] ?? $default);
}
function set_setting(string $key, string $value): void {
    $driver = $GLOBALS['CONFIG']['db']['driver'] ?? 'sqlite';
    $sql = $driver === 'mysql'
        ? 'INSERT INTO settings (skey, svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)'
        : 'INSERT INTO settings (skey, svalue) VALUES (?,?) ON CONFLICT(skey) DO UPDATE SET svalue = excluded.svalue';
    db()->prepare($sql)->execute([$key, $value]);
}

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    static $u = false;
    if ($u === false) {
        $st = db()->prepare('SELECT id, username, display_name, email, role FROM users WHERE id = ?');
        $st->execute([(int)$_SESSION['user_id']]);
        $u = $st->fetch() ?: null;
    }
    return $u;
}
function require_login(): array {
    $u = current_user();
    if (!$u) redirect('/admin/dang-nhap');
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('Bạn không có quyền vào khu vực này.'); }
    return $u;
}
