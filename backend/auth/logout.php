<?php
/**
 * POST /backend/auth/logout.php
 * Destroy session
 */
require_once __DIR__ . '/../../config/config.php';

$_SESSION = [];

// Clear session cookie
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_destroy();

jsonResponse(true, 'Logged out successfully.');
