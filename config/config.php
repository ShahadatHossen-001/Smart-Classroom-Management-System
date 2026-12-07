<?php
/**
 * Application Configuration
 * Smart Classroom and Schedule Management System (SCSMS)
 */

// Environment mode ('local' or 'production')
define('APP_ENV', getenv('APP_ENV') ?: (getenv('RENDER') ? 'production' : 'local'));

// Error reporting (disabled in production to avoid leaking server details)
if (APP_ENV === 'production') {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// Timezone
date_default_timezone_set('Asia/Dhaka');

// Base Paths and URLs
define('APP_NAME', 'Smart Classroom & Schedule Management System');
define('APP_SHORT_NAME', 'SCSMS');
define('APP_VERSION', '1.0.0');

// Physical Root Path
$scriptDir = str_replace('\\', '/', dirname(__DIR__));
define('ROOT_PATH', $scriptDir . '/');

// Robust Base URL calculation (supports Render/reverse-proxy HTTPS and local subfolders)
$isHttps = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
    (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') ||
    (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') ||
    (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
);
$protocol = $isHttps ? "https://" : "http://";
$host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

$envAppUrl = getenv('APP_URL');
if (!empty($envAppUrl)) {
    $baseUrl = rtrim($envAppUrl, '/') . '/';
} else {
    if (preg_match('#^(.*?/(?:scsms|SCSMS|Scsms))#i', $scriptName, $matches)) {
        $basePath = $matches[1];
    } elseif (preg_match('#^/([^/]+)/#', $scriptName, $matches) && !in_array($matches[1], ['admin', 'teacher', 'student', 'maintenance', 'api', 'database', 'includes', 'config', 'assets', 'uploads'])) {
        $basePath = '/' . $matches[1];
    } else {
        $basePath = '';
    }
    $baseUrl = rtrim($protocol . $host . $basePath, '/') . '/';
}
define('BASE_URL', $baseUrl);

// Application Logo URL Resolution (Supports web URLs, relative paths, or auto-detect)
$configuredLogo = 'assets/images/Bangladesh_Agriculture_University_logo.svg';

if (filter_var($configuredLogo, FILTER_VALIDATE_URL)) {
    define('APP_LOGO', $configuredLogo);
} else {
    // Normalize any Windows backslashes or absolute paths
    $normalizedLogo = str_replace('\\', '/', $configuredLogo);
    if (preg_match('#assets/images/.*$#i', $normalizedLogo, $logoMatch)) {
        define('APP_LOGO', BASE_URL . $logoMatch[0]);
    } else {
        define('APP_LOGO', BASE_URL . ltrim($normalizedLogo, '/'));
    }
}

define('UPLOAD_PATH', ROOT_PATH . 'uploads/problems/');
define('UPLOAD_URL', BASE_URL . 'uploads/problems/');

// Ensure upload directory exists
if (!file_exists(UPLOAD_PATH)) {
    @mkdir(UPLOAD_PATH, 0777, true);
}
