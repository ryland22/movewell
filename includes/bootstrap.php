<?php
declare(strict_types=1);

// Shared setup for every page: config, sessions, database and small helpers.

$configFile = __DIR__ . '/config.php';
$CONFIG = is_file($configFile) ? require $configFile : require __DIR__ . '/config.sample.php';

if (!empty($CONFIG['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/** Returns a shared PDO connection, or null if the database is not reachable. */
function db(): ?PDO
{
    global $CONFIG;
    static $pdo = false;
    if ($pdo !== false) {
        return $pdo;
    }
    $c = $CONFIG['db'];
    $dsn = $c['dsn'] ?: sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], (int)$c['port'], $c['name']);
    try {
        $pdo = new PDO($dsn, $c['user'] ?? null, $c['password'] ?? null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('Movewell DB connection failed: ' . $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}

/** HTML-escape a value for output. */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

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

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_admin(): void
{
    $u = current_user();
    if (!$u || ($u['role'] ?? '') !== 'admin') {
        header('Location: login.php');
        exit;
    }
}

function money(?int $cents): string
{
    return $cents === null ? '' : '$' . number_format($cents / 100, $cents % 100 ? 2 : 0);
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}
