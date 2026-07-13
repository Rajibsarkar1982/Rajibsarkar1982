<?php
/**
 * Application Configuration
 */

// Error reporting (disable display_errors in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Timezone
date_default_timezone_set('Asia/Kolkata');

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Application constants
define('APP_NAME', 'Daily Expenditure Management System');
define('APP_VERSION', '1.0.0');

// Path constants (filesystem)
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOADS_PATH', PUBLIC_PATH . '/uploads');
define('BILLS_PATH', UPLOADS_PATH . '/bills');
define('LOGS_PATH', ROOT_PATH . '/logs');

// Base URL - auto-detect regardless of deployment layout
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$scriptFile = str_replace('\\', '/', $_SERVER['SCRIPT_FILENAME'] ?? '');
$publicPath = str_replace('\\', '/', PUBLIC_PATH);

// Compute the URL prefix by removing the script's path-inside-public from SCRIPT_NAME
$relativeInsidePublic = '';
if ($scriptFile && strpos($scriptFile, $publicPath) === 0) {
    $relativeInsidePublic = substr($scriptFile, strlen($publicPath));
}
if ($relativeInsidePublic !== '' && substr($scriptName, -strlen($relativeInsidePublic)) === $relativeInsidePublic) {
    $baseUrl = substr($scriptName, 0, strlen($scriptName) - strlen($relativeInsidePublic));
} else {
    // Fallback: use dirname of script (works for public-as-docroot)
    $baseUrl = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    // If we're in a nested folder, walk up until reaching public root
    if ($baseUrl !== '' && strpos($baseUrl, '/') !== false) {
        // conservative fallback - keep as is
    }
}
$baseUrl = rtrim($baseUrl, '/');
define('BASE_URL', $protocol . '://' . $host . $baseUrl);
define('UPLOADS_URL', BASE_URL . '/uploads');

// File upload limits
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp']);
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/gif',
    'image/webp',
]);

// JWT Configuration
define('JWT_SECRET', 'change-this-to-a-long-random-string-in-production-9f2a7c3e1b8d4f6a');
define('JWT_ALGO', 'HS256');
define('JWT_TTL', 60 * 60 * 8); // 8 hours
define('JWT_COOKIE_NAME', 'dems_token');

// Pagination
define('DEFAULT_PAGE_SIZE', 15);
