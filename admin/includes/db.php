<?php
/**
 * Admin – PDO Database Connection
 * Uses the credentials already set in the parent includes/config.php
 */

// Pull parent config if running standalone
if (!defined('DB_HOST')) {
    require_once dirname(__DIR__, 2) . '/includes/config.php';
}

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;%sdbname=%s;charset=%s',
            DB_HOST,
            defined('DB_PORT') && DB_PORT !== '' ? 'port=' . DB_PORT . ';' : '',
            DB_NAME,
            DB_CHARSET
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            error_log('Database connection error: ' . $e->getMessage());
            die('<div style="font-family:sans-serif;padding:20px;color:#b91c1c;">
                 <strong>Service Temporarily Unavailable:</strong> Unable to connect to the database. Please try again later.
                 </div>');
        }
    }
    return $pdo;
}
