<?php
/**
 * MEDHA — Core Configuration
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// App Metadata
define('APP_NAME', 'MEDHA');
define('APP_TAGLINE', 'Learn Smarter. Grow Better.');
define('APP_VERSION', '1.0.0');

// Auto-detect Base URL (works on XAMPP /study and InfinityFree root)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$rootPath = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));

$baseUrl = '';
if ($docRoot && strpos($rootPath, $docRoot) === 0) {
    $baseUrl = substr($rootPath, strlen($docRoot));
}
$baseUrl = rtrim($baseUrl, '/');
define('BASE_URL', $baseUrl);

// Load .env file from project root if present
$envFile = dirname(__DIR__) . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v, " \t\n\r\0\x0B\"'");
        if ($k !== '' && getenv($k) === false) {
            putenv("{$k}={$v}");
            $_ENV[$k] = $v;
        }
    }
}

// Database Configuration (XAMPP defaults; override in config/secrets.php for InfinityFree)
$secretsFile = __DIR__ . '/secrets.php';
if (file_exists($secretsFile)) {
    require_once $secretsFile;
}
if (!defined('DB_HOST')) define('DB_HOST', '127.0.0.1');
if (!defined('DB_PORT')) define('DB_PORT', '3307');
if (!defined('DB_NAME')) define('DB_NAME', 'medha');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');

// Google Gemini API Configuration (Free Tier compatible)
if (!defined('GEMINI_API_KEY')) {
    define('GEMINI_API_KEY', getenv('GEMINI_API_KEY') ?: '');
}
if (!defined('GEMINI_MODEL')) {
    define('GEMINI_MODEL', 'gemini-3.5-flash-lite');
}

// Upload Directories
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
define('COVER_UPLOAD_DIR', UPLOAD_DIR . '/covers');
define('PDF_UPLOAD_DIR', UPLOAD_DIR . '/pdfs');
define('ASSIGN_UPLOAD_DIR', UPLOAD_DIR . '/assignments');

// Ensure upload directories exist
foreach ([UPLOAD_DIR, COVER_UPLOAD_DIR, PDF_UPLOAD_DIR, ASSIGN_UPLOAD_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

function e(?string $str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
