<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
admin_session_start();
require_auth();

$pdo   = getPDO();
$id    = (int) ($_GET['id'] ?? 0);
$token = $_GET['csrf'] ?? '';

if (!hash_equals(csrf_token(), $token)) {
    flash('error', 'Invalid security token.');
    header('Location: /merchant-brothers/admin/inquiries/');
    exit;
}

$stmt = $pdo->prepare('UPDATE inquiries SET is_read = 1 WHERE id = ?');
$stmt->execute([$id]);
try { sync_notification_read_by_ref($pdo, 'inquiry', $id); } catch (\Throwable $ne) {}

csrf_regenerate();
flash('success', 'Inquiry marked as read.');
header('Location: /merchant-brothers/admin/inquiries/');
exit;
