<?php
// Muat file .env di root project (standar aplikasi web modern, tidak di-commit ke git)
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        list($envKey, $envVal) = explode('=', $line, 2);
        $envKey = trim($envKey);
        $envVal = trim($envVal, " \t\n\r\0\x0B\"'");
        if ($envKey !== '' && !isset($_ENV[$envKey]) && getenv($envKey) === false) {
            $_ENV[$envKey] = $envVal;
            $_SERVER[$envKey] = $envVal;
            if (function_exists('putenv')) {
                @putenv("{$envKey}={$envVal}");
            }
        }
    }
}

if (!function_exists('appEnv')) {
    function appEnv($key, $default = '') {
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
        $val = getenv($key);
        return ($val !== false && $val !== '') ? (string)$val : $default;
    }
}

// Konfigurasi umum aplikasi PetCare (mendukung lokal Laragon & deploy cloud/Docker/Railway)
$isHttpsRequest = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
    || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

if (!defined('BASE_URL')) {
    $envBaseUrl = trim(appEnv('APP_URL'));
    if ($envBaseUrl !== '') {
        define('BASE_URL', rtrim($envBaseUrl, '/') . '/');
    } else {
        $scheme = $isHttpsRequest ? 'https' : 'http';
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: ''), '/');
        $appRoot = rtrim(str_replace('\\', '/', realpath(dirname(__DIR__)) ?: ''), '/');
        $basePath = '/';
        if ($docRoot !== '' && $appRoot !== '' && stripos($appRoot, $docRoot) === 0) {
            $rel = trim(substr($appRoot, strlen($docRoot)), '/');
            $basePath = $rel === '' ? '/' : '/' . $rel . '/';
        }
        define('BASE_URL', $scheme . '://' . $host . $basePath);
    }
}
if (!defined('APP_NAME')) {
    define('APP_NAME', 'PetCare');
}

// Konfigurasi session
if (session_status() === PHP_SESSION_NONE) {
    // Gunakan cakupan cookie yang sama untuk halaman staf dan portal pelanggan.
    $sessionCookiePath = parse_url(BASE_URL, PHP_URL_PATH) ?: '/';
    if (substr($sessionCookiePath, -1) !== '/') {
        $sessionCookiePath .= '/';
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $sessionCookiePath,
        'secure' => $isHttpsRequest,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Autoload classes
spl_autoload_register(function ($class_name) {
    $directories = [
        __DIR__ . '/../classes/',
        __DIR__ . '/../models/',
        __DIR__ . '/../controllers/'
    ];
    
    foreach ($directories as $directory) {
        $file = $directory . $class_name . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Include database connection
require_once __DIR__ . '/database.php';

// Helper functions staf internal
function isLoggedIn() {
    return isset($_SESSION['user_id'])
        && in_array($_SESSION['user_role'] ?? null, ['admin', 'kasir'], true);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function requireRole($allowedRoles) {
    requireLogin();
    if (!in_array($_SESSION['user_role'], $allowedRoles)) {
        header('Location: ' . BASE_URL . 'unauthorized.php');
        exit();
    }
}

// Helper functions pelanggan (portal mandiri)
function isCustomerLoggedIn() {
    return isset($_SESSION['customer_id']) && isset($_SESSION['customer_nama']);
}

function requireCustomerLogin() {
    if (!isCustomerLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit();
    }
}

function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    $data = trim($data ?? '');
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function formatCurrency($amount) {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function formatTanggalWaktu($datetime) {
    if (!$datetime) return '-';
    $time = strtotime($datetime);
    return date('d/m/Y H:i', $time);
}

function formatTanggal($date) {
    if (!$date) return '-';
    $time = strtotime($date);
    return date('d/m/Y', $time);
}
