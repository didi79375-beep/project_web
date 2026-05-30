<?php
/**
 * Notification Utility
 * Handles sending both Emails and simulated SMS messages.
 */
require_once __DIR__ . '/mailer.php';

function sendNotification(string $toEmail, string $toPhone, string $subject, string $htmlContent, string $smsContent): bool {
    // 1. Send Email
    return sendPlatformEmail($toEmail, $subject, $htmlContent);
}

/**
 * Simulates sending an SMS message.
 * Logs the message to a file for demonstration purposes.
 */
function simulateSMS(string $phone, string $message): bool {
    if (empty($phone)) return false;

    $logFile = __DIR__ . '/../../logs/sms_log.txt';
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] TO: {$phone} | MSG: {$message}\n";

    if (!is_dir(dirname($logFile))) {
        mkdir(dirname($logFile), 0755, true);
    }

    return file_put_contents($logFile, $logEntry, FILE_APPEND) !== false;
}
