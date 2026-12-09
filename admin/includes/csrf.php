<?php
/**
 * CSRF Token Helper
 */

function csrf_ensure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Generate (once per session) or return existing CSRF token.
 */
function csrf_token(): string
{
    csrf_ensure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF field for forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

/**
 * Validate the CSRF token from POST or GET.
 */
function csrf_verify(bool $dieOnFailure = false): bool
{
    csrf_ensure_session();
    $submitted = $_POST['csrf_token'] ?? $_GET['csrf'] ?? '';
    $valid = !empty($submitted) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $submitted);
    
    if (!$valid && $dieOnFailure) {
        http_response_code(403);
        die('<h1 style="font-family:sans-serif;color:#c00">403 – CSRF token mismatch. Please go back and try again.</h1>');
    }
    return $valid;
}

/**
 * Regenerate CSRF token after a successful form submission.
 */
function csrf_regenerate(): void
{
    csrf_ensure_session();
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
