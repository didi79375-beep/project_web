<?php
/**
 * POST /backend/auth/register.php
 * Register a new client user
 */
require_once __DIR__ . '/../../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

// ─── Parse input ──────────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$fullName = sanitize($input['full_name'] ?? '');
$email    = filter_var(trim($input['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$password = $input['password'] ?? '';
$phone    = sanitize($input['phone'] ?? '');

// ─── Validation ───────────────────────────────────────────
$errors = [];

if (strlen($fullName) < 3) {
    $errors[] = 'Full name must be at least 3 characters.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email address.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}
if (!preg_match('/[A-Z]/', $password)) {
    $errors[] = 'Password must contain at least one uppercase letter.';
}
if (!preg_match('/[0-9]/', $password)) {
    $errors[] = 'Password must contain at least one number.';
}
if (!empty($errors)) {
    jsonResponse(false, implode(' ', $errors), [], 422);
}

// ─── Check duplicate email ────────────────────────────────
$pdo  = Database::getConnection();
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(false, 'This email address is already registered.', [], 409);
}

// ─── Insert user ──────────────────────────────────────────
$hash = password_hash($password, HASH_ALGO, ['cost' => BCRYPT_COST]);

$stmt = $pdo->prepare(
    'INSERT INTO users (full_name, email, password_hash, phone, role)
     VALUES (?, ?, ?, ?, ?)'
);
$stmt->execute([$fullName, $email, $hash, $phone, 'client']);
$userId = (int)$pdo->lastInsertId();

// ─── Send Welcome Email ───────────────────────────────────
require_once __DIR__ . '/../utils/mailer.php';

$welcomeContent = "
    <h2>Welcome to InsureEase, {$fullName}! 🎉</h2>
    <p>Thank you for creating an account with us. We're thrilled to have you on board.</p>
    <div class='box'>
        <strong>Your Registration Details:</strong><br>
        Email: {$email}<br>
        Role: Client Account
    </div>
    <p>You can now log in to your dashboard to request insurance quotes, manage your policies, and keep your vehicle covered safely.</p>
    <a href='" . BASE_URL . "/login.html' class='btn'>Go to Login</a>
";
sendPlatformEmail($email, 'Welcome to InsureEase!', $welcomeContent);

jsonResponse(true, 'Registration successful. You can now login.', [
    'user_id' => $userId,
    'name'    => $fullName,
    'email'   => $email,
], 201);
