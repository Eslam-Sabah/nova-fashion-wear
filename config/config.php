<?php
/**
 * NØVA Fashion Wear — Global Application Configuration
 * File: config/config.php
 */

// ----------------------------------------------------------------
// Environment Detection
// ----------------------------------------------------------------
define('NOVA_ENV', getenv('NOVA_ENV') ?: 'development'); // 'production' | 'development'

// ----------------------------------------------------------------
// Application Identity
// ----------------------------------------------------------------
define('APP_NAME',    'NØVA Fashion Wear');
define('APP_SLOGAN',  'Wear the Difference');
define('APP_VERSION', '1.0.0');
define('APP_EMAIL',   'hello@nova-fashion.com');
define('APP_PHONE',   '+1-800-NOVA-WEAR');

// ----------------------------------------------------------------
// URLs
// ----------------------------------------------------------------
// Auto-detect base URL dynamically for any host or subfolder
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $docRoot  = !empty($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'])) : '';
    $appRoot  = str_replace('\\', '/', dirname(__DIR__));
    
    if (!empty($docRoot) && str_starts_with($appRoot, $docRoot)) {
        $subDir = trim(substr($appRoot, strlen($docRoot)), '/');
        $basePath = !empty($subDir) ? '/' . $subDir : '';
    } else {
        $basePath = '';
    }
    define('BASE_URL', $protocol . '://' . $host . $basePath);
}

define('ASSETS_URL',  BASE_URL . '/assets');
define('UPLOADS_URL', BASE_URL . '/uploads');
define('API_URL',     BASE_URL . '/api');

// ----------------------------------------------------------------
// Filesystem Paths
// ----------------------------------------------------------------
define('ROOT_PATH',   dirname(__DIR__)); // project root
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('LOGS_PATH',   ROOT_PATH . '/logs');
define('CACHE_PATH',  ROOT_PATH . '/cache');

// Ensure upload subdirectories exist
$uploadDirs = [
    UPLOAD_PATH . '/products',
    UPLOAD_PATH . '/avatars',
    UPLOAD_PATH . '/categories',
    LOGS_PATH,
    CACHE_PATH,
];
foreach ($uploadDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}
unset($uploadDirs, $dir);

// ----------------------------------------------------------------
// File Upload Settings
// ----------------------------------------------------------------
define('MAX_FILE_SIZE',       5 * 1024 * 1024); // 5 MB in bytes
define('MAX_AVATAR_SIZE',     2 * 1024 * 1024); // 2 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_EXTENSIONS',  ['jpg', 'jpeg', 'png', 'webp', 'gif']);

// ----------------------------------------------------------------
// Session Configuration
// ----------------------------------------------------------------
define('SESSION_NAME',     'nova_session');
define('SESSION_LIFETIME', 60 * 60 * 24 * 30); // 30 days in seconds
define('COOKIE_SECURE',    NOVA_ENV === 'production');
define('COOKIE_HTTPONLY',  true);
define('COOKIE_SAMESITE',  'Lax');

// Start session with secure settings (call once, before any output)
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => COOKIE_SECURE,
        'httponly' => COOKIE_HTTPONLY,
        'samesite' => COOKIE_SAMESITE,
    ]);
    session_start();
}

// ----------------------------------------------------------------
// Pagination Defaults
// ----------------------------------------------------------------
define('DEFAULT_PER_PAGE',     12);
define('ADMIN_PER_PAGE',       20);
define('MAX_PER_PAGE',         100);

// ----------------------------------------------------------------
// Order & Shipping
// ----------------------------------------------------------------
define('FREE_SHIPPING_THRESHOLD', 150.00); // Orders above this get free shipping
define('STANDARD_SHIPPING_COST',  9.99);
define('EXPRESS_SHIPPING_COST',   19.99);
define('TAX_RATE',                0.08);   // 8% — adjust per jurisdiction

// ----------------------------------------------------------------
// Security
// ----------------------------------------------------------------
define('BCRYPT_COST',    12);   // password_hash cost factor
define('TOKEN_LENGTH',   64);   // length of CSRF / password-reset tokens
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_DURATION',   15 * 60); // 15 minutes in seconds

// ----------------------------------------------------------------
// Cache
// ----------------------------------------------------------------
define('CACHE_TTL',   3600); // 1 hour default cache TTL

// ----------------------------------------------------------------
// Error Reporting
// ----------------------------------------------------------------
if (NOVA_ENV === 'production') {
    error_reporting(0);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', LOGS_PATH . '/php_errors.log');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
}

// ----------------------------------------------------------------
// Timezone
// ----------------------------------------------------------------
date_default_timezone_set('UTC');

// ----------------------------------------------------------------
// Autoload core files
// ----------------------------------------------------------------
require_once ROOT_PATH . '/config/database.php';
require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/auth.php';
