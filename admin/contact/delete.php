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

$stmt = $pdo->prepare('SELECT id, full_name FROM contact_messages WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$msg = $stmt->fetch();

if (!$msg) {
    flash('error', 'Contact message not found.');
    header('Location: /merchant-brothers/admin/contact/');
    exit;
}

$pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
try { delete_notifications_by_ref($pdo, 'contact', $id); } catch (\Throwable $ne) {}

csrf_regenerate();
flash('success', "Message from \"{$msg['full_name']}\" deleted successfully.");
header('Location: /merchant-brothers/admin/contact/');
exit;
