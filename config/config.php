<?php
/**
 * Central Configuration
 * Insurance Quote & Subscription Platform
 *
 * IMPORTANT: Change DB credentials before deploying!
 */

// ─── Environment ──────────────────────────────────────────
define('APP_NAME',    'InsureEase Platform');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     'development'); // 'production' on live server
define('BASE_URL',    'http://localhost/insurance');

// ─── Database ─────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'insurance_platform');
define('DB_USER', 'root');
define('DB_PASS', '');          // Change for production

define('MAIL_ENABLED', true);
define('MAIL_FROM_ADDRESS', 'didi79375@gmail.com'); // Updated with your email
define('MAIL_FROM_NAME',    'InsureEase System');

// SMTP Settings
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587); // 587 for TLS, 465 for SSL
define('SMTP_USER', 'didi79375@gmail.com'); // Put your Gmail here
define('SMTP_PASS', 'nxux gaiu epky pnyg');    // Put your App Password here
define('SMTP_AUTH', true);
define('SMTP_SECURE', 'tls'); // 'tls' or 'ssl'

// ─── Session ──────────────────────────────────────────────
define('SESSION_LIFETIME', 3600);   // 1 hour in seconds
define('SESSION_NAME',     'INSURE_SESS');

// ─── File Upload ──────────────────────────────────────────
define('UPLOAD_DIR',      __DIR__ . '/../uploads/');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);   // 5 MB
define('ALLOWED_MIMES',   ['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_EXT',     ['pdf', 'jpg', 'jpeg', 'png', 'webp']);

// ─── Security ─────────────────────────────────────────────
define('BCRYPT_COST', 12);
define('HASH_ALGO',   PASSWORD_BCRYPT);

// ─── CORS / Headers ───────────────────────────────────────
// header('Content-Type: application/json; charset=utf-8'); // Removed to allow HTML views
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');

if (APP_ENV === 'development') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// ─── Session Init ─────────────────────────────────────────
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
if (APP_ENV === 'production') {
    ini_set('session.cookie_secure', 1);
}

session_name(SESSION_NAME);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ─── Autoload ─────────────────────────────────────────────
require_once __DIR__ . '/database.php';

// ─── Helper: JSON response ────────────────────────────────
function jsonResponse(bool $success, string $message, array $data = [], int $code = 200): void {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($code);
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ─── Helper: require authenticated session ────────────────
function requireAuth(string $role = ''): array {
    if (empty($_SESSION['user_id'])) {
        jsonResponse(false, 'Unauthorized. Please login.', [], 401);
    }
    if ($role && $_SESSION['user_role'] !== $role) {
        jsonResponse(false, 'Forbidden. Insufficient permissions.', [], 403);
    }
    return [
        'id'   => $_SESSION['user_id'],
        'role' => $_SESSION['user_role'],
        'name' => $_SESSION['user_name'],
    ];
}

// ─── Helper: sanitize input ───────────────────────────────
function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// ─── Helper: generate unique reference ────────────────────
function generateRef(string $prefix = 'REF'): string {
    return strtoupper($prefix) . '-' . strtoupper(bin2hex(random_bytes(6))) . '-' . date('Y');
}

// ─── Error logging ────────────────────────────────────────
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
