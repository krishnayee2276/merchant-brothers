<?php
/**
 * Merchant Brothers – Mailer System
 * SMTP-ready email architecture with fallback logger.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

function send_email(string $to, string $subject, string $body, string $fromName = 'Merchant Brothers'): bool
{
    $smtpHost = get_setting('smtp_host', defined('SMTP_HOST') ? SMTP_HOST : '');
    $smtpUser = get_setting('smtp_user', defined('SMTP_USER') ? SMTP_USER : '');
    $smtpPass = get_setting('smtp_pass', defined('SMTP_PASS') ? SMTP_PASS : '');
    $smtpPort = (int)get_setting('smtp_port', defined('SMTP_PORT') ? SMTP_PORT : '587');
    $smtpFrom = get_setting('site_email', defined('SMTP_FROM') ? SMTP_FROM : 'info@merchantbrothers.com');

    $safeSubject = trim(preg_replace('/[\r\n]+/', ' ', $subject));
    $safeTo      = trim(preg_replace('/[\r\n]+/', '', $to));
    $safeFrom    = trim(preg_replace('/[\r\n]+/', ' ', $fromName));

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . sprintf('=?UTF-8?B?%s?= <%s>', base64_encode($safeFrom), $smtpFrom) . "\r\n";
    $headers .= "Reply-To: " . $smtpFrom . "\r\n";
    $headers .= "X-Mailer: PHP/" . phpversion();

    $safeHtmlText = nl2br(htmlspecialchars($body, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));

    $htmlBody = "
    <!DOCTYPE html>
    <html>
    <head><meta charset='UTF-8'></head>
    <body style='font-family: Arial, sans-serif; background-color: #f4f6f8; padding: 20px; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; padding: 30px; border: 1px solid #e5e7eb;'>
            <div style='border-bottom: 2px solid #164A41; padding-bottom: 15px; margin-bottom: 20px;'>
                <h2 style='color: #164A41; margin: 0; font-size: 22px;'>Merchant Brothers</h2>
            </div>
            <div style='font-size: 14px; line-height: 1.6; color: #374151;'>
                " . $safeHtmlText . "
            </div>
            <div style='margin-top: 30px; pt-15; border-top: 1px solid #e5e7eb; font-size: 12px; color: #9ca3af; text-align: center;'>
                &copy; " . date('Y') . " Merchant Brothers Industrial Supply. All rights reserved.
            </div>
        </div>
    </body>
    </html>";

    $sent = false;

    // If SMTP Host is configured, attempt sending
    if (!empty($smtpHost)) {
        try {
            ini_set('SMTP', $smtpHost);
            ini_set('smtp_port', (string)$smtpPort);
            $sent = @mail($safeTo, $safeSubject, $htmlBody, $headers);
        } catch (\Throwable $e) {
            $sent = false;
        }
    } else {
        // Fallback to standard mail()
        $sent = @mail($safeTo, $safeSubject, $htmlBody, $headers);
    }

    // Always log for audit and verification
    log_email($safeTo, $safeSubject, $body, $sent);

    return $sent;
}

function log_email(string $to, string $subject, string $body, bool $sent): void
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/email.log';
    $timestamp = date('Y-m-d H:i:s');
    $status = $sent ? 'SENT' : 'LOGGED_ONLY';
    $logMessage = "[$timestamp] [$status] To: $to | Subject: $subject\nBody:\n$body\n" . str_repeat('-', 60) . "\n";
    @file_put_contents($logFile, $logMessage, FILE_APPEND);
}
