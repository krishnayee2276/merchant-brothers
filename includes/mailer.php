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
    $smtpFrom = get_setting('site_email', defined('SMTP_FROM') ? SMTP_FROM : 'info@infomerchantbrother.com');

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
    $mailNote = '';

    // 1. Primary: Resend API (if API key configured)
    $resendKey  = trim((string)(defined('RESEND_API_KEY') && RESEND_API_KEY !== '' ? RESEND_API_KEY : (getenv('RESEND_API_KEY') ?: get_setting('resend_api_key', ''))));
    $resendFrom = trim((string)(defined('RESEND_FROM') && RESEND_FROM !== '' ? RESEND_FROM : (getenv('RESEND_FROM') ?: get_setting('resend_from', 'info@infomerchantbrother.com'))));
    if ($resendFrom === '' || $resendFrom === 'onboarding@resend.dev') {
        $resendFrom = 'info@infomerchantbrother.com';
    }

    if ($resendKey !== '' && filter_var($safeTo, FILTER_VALIDATE_EMAIL)) {
        $sent = send_via_resend($resendKey, $resendFrom, $safeFrom, $safeTo, $safeSubject, $htmlBody, $smtpFrom, $mailNote);
    } elseif ($resendKey === '') {
        $mailNote = 'RESEND_API_KEY not configured';
    }

    // 2. Fallback: SMTP / PHP mail()
    if (!$sent && !empty($smtpHost)) {
        try {
            ini_set('SMTP', $smtpHost);
            ini_set('smtp_port', (string)$smtpPort);
            $sent = @mail($safeTo, $safeSubject, $htmlBody, $headers);
        } catch (\Throwable $e) {
            $sent = false;
        }
    } elseif (!$sent && $resendKey === '') {
        $sent = @mail($safeTo, $safeSubject, $htmlBody, $headers);
    }

    // Always log for audit and verification
    log_email($safeTo, $safeSubject, $body, $sent, $mailNote);

    return $sent;
}

function send_via_resend(string $apiKey, string $fromEmail, string $fromName, string $to, string $subject, string $htmlBody, string $replyTo, string &$note = ''): bool
{
    $payload = json_encode([
        'from'     => sprintf('%s <%s>', $fromName, $fromEmail),
        'to'       => [$to],
        'subject'  => $subject,
        'html'     => $htmlBody,
        'reply_to' => $replyTo,
    ]);
    if ($payload === false) {
        $note = 'Resend JSON encode failed';
        return false;
    }

    if (function_exists('curl_init')) {
        $ch = @curl_init('https://api.resend.com/emails');
        if ($ch) {
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $apiKey,
                    'Content-Type: application/json',
                ],
            ]);
            $resp = curl_exec($ch);
            $cerr = curl_error($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code >= 200 && $code < 300) {
                $rData = json_decode((string)$resp, true);
                $rId   = is_array($rData) ? (string)($rData['id'] ?? '') : '';
                $note  = 'Resend HTTP ' . $code . ($rId !== '' ? ' (id: ' . $rId . ')' : '');
                return true;
            }
            $note = 'Resend HTTP ' . $code . ($cerr ? " ($cerr)" : '') . ': ' . (string)$resp;
            error_log($note);
            return false;
        }
    }

    // Fallback to stream context if cURL extension is unavailable
    $ctx = stream_context_create([
        'http' => [
            'method'        => 'POST',
            'header'        => "Authorization: Bearer {$apiKey}\r\nContent-Type: application/json\r\n",
            'content'       => $payload,
            'timeout'       => 10,
            'ignore_errors' => true,
        ],
    ]);
    $resp = @file_get_contents('https://api.resend.com/emails', false, $ctx);
    $statusLine = $http_response_header[0] ?? '';
    if (preg_match('/\s(2\d\d)\s/', $statusLine)) {
        $rData = json_decode((string)$resp, true);
        $rId   = is_array($rData) ? (string)($rData['id'] ?? '') : '';
        $note  = 'Resend stream ' . $statusLine . ($rId !== '' ? ' (id: ' . $rId . ')' : '');
        return true;
    }
    $note = 'Resend stream error (' . $statusLine . '): ' . (string)$resp;
    error_log($note);
    return false;
}

function log_email(string $to, string $subject, string $body, bool $sent, string $note = ''): void
{
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/email.log';
    $timestamp = date('Y-m-d H:i:s');
    $status = $sent ? 'SENT' : 'LOGGED_ONLY';
    $noteStr = $note !== '' ? " | Note: $note" : '';
    $logMessage = "[$timestamp] [$status] To: $to | Subject: $subject$noteStr\nBody:\n$body\n" . str_repeat('-', 60) . "\n";
    @file_put_contents($logFile, $logMessage, FILE_APPEND);
}
