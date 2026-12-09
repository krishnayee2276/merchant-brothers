<?php
/**
 * Admin – Authentication & Session Guard
 */

const ADMIN_SESSION_KEY   = 'mb_admin_id';
const REMEMBER_COOKIE     = 'mb_admin_remember';
const REMEMBER_DURATION   = 60 * 60 * 24 * 30; // 30 days

/**
 * Bootstrap a secure session (call once at the very top of every admin page).
 */
function admin_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? null) == 443) {
        return true;
    }
    return strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => admin_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Require the admin to be logged in. Redirect to login if not.
 */
function require_auth(): void
{
    admin_session_start();

    if (!empty($_SESSION[ADMIN_SESSION_KEY])) {
        return; // already logged in
    }

    // Check remember-me cookie
    if (!empty($_COOKIE[REMEMBER_COOKIE])) {
        $token     = (string) $_COOKIE[REMEMBER_COOKIE];
        $tokenHash = hash('sha256', $token);
        require_once __DIR__ . '/db.php';
        $pdo  = getPDO();
        $stmt = $pdo->prepare('SELECT id FROM admins WHERE remember_token = ? LIMIT 1');
        $stmt->execute([$tokenHash]);
        $admin = $stmt->fetch();
        if ($admin) {
            $_SESSION[ADMIN_SESSION_KEY] = $admin['id'];
            session_regenerate_id(true);
            return;
        }
        // Invalid cookie – clear it
        setcookie(REMEMBER_COOKIE, '', time() - 3600, '/', '', admin_is_https(), true);
    }

    // Not authenticated
    $loginUrl = '/merchant-brothers/admin/login.php';
    header("Location: $loginUrl");
    exit;
}

/**
 * Log the admin in. Optionally set remember-me cookie.
 */
function admin_login(int $adminId, bool $remember = false): void
{
    admin_session_start();
    session_regenerate_id(true);
    $_SESSION[ADMIN_SESSION_KEY] = $adminId;

    if ($remember) {
        $token     = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        require_once __DIR__ . '/db.php';
        $pdo  = getPDO();
        $stmt = $pdo->prepare('UPDATE admins SET remember_token = ? WHERE id = ?');
        $stmt->execute([$tokenHash, $adminId]);
        setcookie(REMEMBER_COOKIE, $token, time() + REMEMBER_DURATION, '/', '', admin_is_https(), true);
    }
}

/**
 * Destroy the admin session and remember-me cookie.
 */
function admin_logout(): void
{
    admin_session_start();

    if (!empty($_SESSION[ADMIN_SESSION_KEY])) {
        $adminId = $_SESSION[ADMIN_SESSION_KEY];
        require_once __DIR__ . '/db.php';
        $pdo  = getPDO();
        $stmt = $pdo->prepare('UPDATE admins SET remember_token = NULL WHERE id = ?');
        $stmt->execute([$adminId]);
    }

    $_SESSION = [];
    session_destroy();
    setcookie(REMEMBER_COOKIE, '', time() - 3600, '/', '', admin_is_https(), true);
}

/**
 * Return the currently-logged-in admin row.
 */
function current_admin(): array
{
    static $admin = null;
    if ($admin === null && !empty($_SESSION[ADMIN_SESSION_KEY])) {
        require_once __DIR__ . '/db.php';
        $pdo  = getPDO();
        $stmt = $pdo->prepare('SELECT id, name, email FROM admins WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION[ADMIN_SESSION_KEY]]);
        $admin = $stmt->fetch() ?: [];
    }
    return $admin ?? [];
}
