<?php
/**
 * POST /backend/auth/login.php
 * Authenticate user and start session
 */
require_once __DIR__ . '/../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

// ─── Parse input ──────────────────────────────────────────
$input    = json_decode(file_get_contents('php://input'), true);
if (!$input) $input = $_POST;

$email    = filter_var(trim($input['email']    ?? ''), FILTER_SANITIZE_EMAIL);
$password = $input['password'] ?? '';

// ─── Basic validation ─────────────────────────────────────
if (!$email || !$password) {
    jsonResponse(false, 'Email and password are required.', [], 422);
}

// ─── Brute-force mitigation: small artificial delay ───────
usleep(200000); // 0.2 seconds

// ─── Fetch user ───────────────────────────────────────────
$pdo  = Database::getConnection();
$stmt = $pdo->prepare(
    'SELECT id, full_name, email, password_hash, role, is_active
     FROM users WHERE email = ? LIMIT 1'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

// Use constant-time comparison to prevent timing attacks
if (!$user || !password_verify($password, $user['password_hash'])) {
    jsonResponse(false, 'Invalid email or password.', [], 401);
}

if (!$user['is_active']) {
    jsonResponse(false, 'Your account has been deactivated. Contact support.', [], 403);
}

// ─── Regenerate session ID (session fixation prevention) ──
session_regenerate_id(true);

// ─── Store session ────────────────────────────────────────
$_SESSION['user_id']    = $user['id'];
$_SESSION['user_name']  = $user['full_name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role']  = $user['role'];
$_SESSION['login_time'] = time();

// ─── Check if password needs rehash ──────────────────────
if (password_needs_rehash($user['password_hash'], HASH_ALGO, ['cost' => BCRYPT_COST])) {
    $newHash = password_hash($password, HASH_ALGO, ['cost' => BCRYPT_COST]);
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([$newHash, $user['id']]);
}

jsonResponse(true, 'Login successful.', [
    'user_id' => $user['id'],
    'name'    => $user['full_name'],
    'email'   => $user['email'],
    'role'    => $user['role'],
], 200);
