<?php

// Load .env file if present (looks alongside includes/, i.e. project root)
$envFile = __DIR__ . '/../.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '#')) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

/**
 * Helper: read an env var with a fallback default.
 */
function env(string $key, string $default = ''): string {
    $val = getenv($key);
    return ($val !== false && $val !== '') ? $val : $default;
}

// --- Database ---
if (!defined('DB_HOST')) define('DB_HOST', env('DB_HOST', 'localhost'));
if (!defined('DB_NAME')) define('DB_NAME', env('DB_NAME', 'traffic_system'));
if (!defined('DB_USER')) define('DB_USER', env('DB_USER', 'root'));
if (!defined('DB_PASS')) define('DB_PASS', env('DB_PASS', ''));

// --- Application ---
if (!defined('SITE_NAME')) define('SITE_NAME', env('SITE_NAME', 'نظام المخالفات المرورية - تونس'));
if (!defined('SITE_URL'))  define('SITE_URL',  env('SITE_URL',  'http://localhost/traffic-system'));
if (!defined('CURRENCY'))  define('CURRENCY',  env('CURRENCY',  'د.ت'));

// --- Upload Limits ---
if (!defined('UPLOAD_MAX_SIZE'))      define('UPLOAD_MAX_SIZE',      (int) env('UPLOAD_MAX_SIZE', '2097152'));
if (!defined('UPLOAD_ALLOWED_TYPES')) define('UPLOAD_ALLOWED_TYPES', env('UPLOAD_ALLOWED_TYPES', 'image/jpeg,image/jpg,image/png,image/gif'));

// --- Session ---
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- Debug / Error Reporting ---
$debug = filter_var(env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN);
error_reporting($debug ? E_ALL : 0);
ini_set('display_errors', $debug ? '1' : '0');

// --- Timezone ---
date_default_timezone_set(env('APP_TIMEZONE', 'Africa/Tunis'));
?>