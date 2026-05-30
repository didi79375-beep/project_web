<?php
/**
 * GET /backend/auth/check_session.php
 * Returns current authenticated user info
 */
require_once __DIR__ . '/../../config/config.php';

if (empty($_SESSION['user_id'])) {
    jsonResponse(false, 'Not authenticated.', [], 401);
}

// Auto-expire session after SESSION_LIFETIME
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > SESSION_LIFETIME) {
    session_destroy();
    jsonResponse(false, 'Session expired. Please login again.', [], 401);
}

jsonResponse(true, 'Authenticated.', [
    'user_id' => $_SESSION['user_id'],
    'name'    => $_SESSION['user_name'],
    'email'   => $_SESSION['user_email'],
    'role'    => $_SESSION['user_role'],
]);
