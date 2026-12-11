#!/bin/sh
set -e

# Configure Apache to listen on Railway's dynamic PORT (defaults to 80)
PORT="${PORT:-80}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Generate includes/config.php reading Railway/Docker environment variables safely at runtime
if [ ! -f /var/www/html/includes/config.php ]; then
    cat > /var/www/html/includes/config.php <<'EOF'
<?php
$siteUrl = getenv('SITE_URL');
if (!$siteUrl) {
    $pubDom = getenv('RAILWAY_PUBLIC_DOMAIN');
    $siteUrl = $pubDom ? ('https://' . $pubDom . '/merchant-brothers') : 'http://localhost/merchant-brothers';
}

define('SITE_NAME',    getenv('SITE_NAME') ?: 'Merchant Brothers');
define('SITE_TAGLINE', getenv('SITE_TAGLINE') ?: 'Precision in Every Industrial Part');
define('SITE_URL',     $siteUrl);
define('BASE_PATH',    '/merchant-brothers');
define('SITE_EMAIL',   getenv('SITE_EMAIL') ?: 'info.merchantbrothers@gmail.com');
define('SITE_PHONE',   getenv('SITE_PHONE') ?: '8128464275');
define('SITE_ADDRESS', getenv('SITE_ADDRESS') ?: 'FF -23, merchant brothers, Kanku Complex, Opp. Welcome Party Plot, Modhera Road, Mehsana - 384002');

define('DB_HOST',    getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: 'localhost'));
define('DB_PORT',    getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306'));
define('DB_NAME',    getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'merchant_brothers'));
define('DB_USER',    getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root'));
define('DB_PASS',    getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : ''));
define('DB_CHARSET', 'utf8mb4');

define('RESEND_API_KEY', getenv('RESEND_API_KEY') ?: '');
define('RESEND_FROM',    getenv('RESEND_FROM') ?: 'info@infomerchantbrother.com');

define('COPY_YEAR', date('Y'));

ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    @mkdir($logDir, 0755, true);
}
ini_set('error_log', $logDir . '/php_errors.log');
error_reporting(E_ALL);
EOF
    chown www-data:www-data /var/www/html/includes/config.php
    chmod 640 /var/www/html/includes/config.php
fi

# Ensure runtime writable directories exist (safe even when a Railway volume is mounted)
mkdir -p /var/www/html/logs /var/www/html/storage/cache/rate_limit /var/www/html/uploads/inquiries
chown -R www-data:www-data /var/www/html/logs /var/www/html/storage /var/www/html/uploads/inquiries

exec "$@"
