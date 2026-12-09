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

$id     = (int) ($_GET['id'] ?? 0);
$status = trim($_GET['status'] ?? 'replied');

if (!in_array($status, ['pending', 'replied'], true)) {
    $status = 'replied';
}

$pdo  = getPDO();
$stmt = $pdo->prepare('UPDATE contact_messages SET reply_status = ?, is_read = 1 WHERE id = ?');
$stmt->execute([$status, $id]);
try { sync_notification_read_by_ref($pdo, 'contact', $id); } catch (\Throwable $ne) {}

csrf_regenerate();
flash('success', 'Reply status updated to ' . ucfirst($status) . '.');

$redirect = $_SERVER['HTTP_REFERER'] ?? '/merchant-brothers/admin/contact/';
header('Location: ' . $redirect);
exit;
