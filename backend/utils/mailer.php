<?php
/**
 * Email Utility
 * Handles sending HTML emails using PHP's native mail() function.
 */

/**
 * Email Utility (PHPMailer Version)
 * Sends professional HTML emails via SMTP.
 * 
 * NOTE: Requires PHPMailer files to be present in backend/utils/PHPMailer/
 */

// Include PHPMailer classes
require_once __DIR__ . '/PHPMailer/Exception.php';
require_once __DIR__ . '/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendPlatformEmail(string $to, string $subject, string $htmlContent): bool {
    if (!defined('MAIL_ENABLED') || !MAIL_ENABLED) {
        return true; 
    }

    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = SMTP_AUTH;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        // Recipients
        $mail->setFrom(MAIL_FROM_ADDRESS, MAIL_FROM_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        
        $mail->Body = "
        <html>
        <head>
            <style>
                body { font-family: 'Segoe UI', Arial, sans-serif; background-color: #f8fafc; padding: 20px; color: #1e293b; }
                .container { max-width: 600px; margin: 0 auto; background: #ffffff; padding: 30px; border-radius: 12px; border: 1px solid #e2e8f0; }
                .header { text-align: center; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9; }
                .header h1 { color: #2563eb; margin: 0; font-size: 24px; font-weight: 700; }
                .content { line-height: 1.6; font-size: 16px; color: #334155; }
                .footer { text-align: center; margin-top: 30px; padding-top: 20px; color: #94a3b8; font-size: 13px; border-top: 1px solid #f1f5f9; }
                .btn { display: inline-block; padding: 12px 28px; background-color: #2563eb; color: #ffffff !important; text-decoration: none; border-radius: 8px; font-weight: 600; margin-top: 20px;}
                .box { background: #f1f5f9; padding: 15px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #2563eb; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🛡️ InsureEase</h1>
                </div>
                <div class='content'>
                    {$htmlContent}
                </div>
                <div class='footer'>
                    <p>This is an automated message from the InsureEase platform.</p>
                    <p>&copy; " . date('Y') . " InsureEase. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Error: {$mail->ErrorInfo}");
        return false;
    }
}
