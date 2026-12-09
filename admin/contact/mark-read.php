<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
admin_session_start();
require_auth();

if (!csrf_verify()) {
    flash('error', 'CSRF token mismatch.');
    header('Location: /merchant-brothers/admin/contact/');
    exit;
}

$id  = (int) ($_GET['id'] ?? 0);
$pdo = getPDO();
$pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$id]);
try { sync_notification_read_by_ref($pdo, 'contact', $id); } catch (\Throwable $ne) {}

csrf_regenerate();
flash('success', 'Message marked as read.');
$redirect = $_SERVER['HTTP_REFERER'] ?? '/merchant-brothers/admin/contact/';
header('Location: ' . $redirect);
exit;
