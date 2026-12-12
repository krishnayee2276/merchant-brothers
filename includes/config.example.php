<?php
/**
 * Merchant Brothers – Site Configuration Template
 * Copy this file to includes/config.php and fill in your environment-specific values.
 */

define('SITE_NAME',    'Merchant Brothers');
define('SITE_TAGLINE', 'Precision in Every Industrial Part');
define('SITE_URL',     'https://your-domain.example');
define('BASE_PATH',    '');
define('SITE_EMAIL',   'contact@your-domain.example');
define('SITE_PHONE',   '0000000000');
define('SITE_ADDRESS', 'Your Business Address');

// Database credentials
define('DB_HOST',    'localhost');
define('DB_NAME',    'merchant_brothers');
define('DB_USER',    'your_db_user');
define('DB_PASS',    'your_db_password');
define('DB_CHARSET', 'utf8mb4');

// Gmail SMTP (PHPMailer on port 587 STARTTLS)
define('SMTP_HOST',   'smtp.gmail.com');
define('SMTP_PORT',   587);
define('SMTP_SECURE', 'tls');
define('SMTP_USER',   'info.merchantbrothers@gmail.com');
define('SMTP_PASS',   'YOUR_GMAIL_APP_PASSWORD');
define('SMTP_FROM',   'info.merchantbrothers@gmail.com');

// Resend Email API (Optional fallback – leave blank if using Gmail SMTP)
define('RESEND_API_KEY', '');
define('RESEND_FROM',    'info@infomerchantbrother.com');

// Year for copyright
define('COPY_YEAR', date('Y'));

// Production Error Handling & Internal Logging
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
ini_set('error_log', $logDir . '/php_errors.log');
error_reporting(E_ALL);
