<?php
/**
 * POST /backend/admin/send_custom_message.php
 * Admin: Send a custom Email/SMS to a specific user
 */
require_once __DIR__ . '/../../config/config.php';
requireAuth('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', [], 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$userId  = (int)($input['user_id'] ?? 0);
$message = sanitize($input['message'] ?? '');
$subject = sanitize($input['subject'] ?? 'Notification from InsureEase');

if ($userId <= 0 || empty($message)) {
    jsonResponse(false, 'User ID and message are required.', [], 422);
}

$pdo = Database::getConnection();
$stmt = $pdo->prepare('SELECT full_name, email, phone FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse(false, 'User not found.', [], 404);
}

require_once __DIR__ . '/../utils/notification.php';

$htmlContent = "
    <h2>Message from InsureEase Administration</h2>
    <p>Dear {$user['full_name']},</p>
    <div class='box'>
        {$message}
    </div>
    <p>If you have any questions, feel free to contact our support team.</p>
";

$smsContent = "InsureEase: {$message}";

$success = sendNotification($user['email'], $user['phone'] ?? '', $subject, $htmlContent, $smsContent);

if ($success) {
    jsonResponse(true, 'Message sent successfully to ' . $user['full_name']);
} else {
    jsonResponse(false, 'Failed to send notification.');
}
