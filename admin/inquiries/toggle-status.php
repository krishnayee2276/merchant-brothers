<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

if (!csrf_verify()) {
    flash('error', 'CSRF token mismatch.');
    header('Location: /merchant-brothers/admin/inquiries/');
    exit;
}

$id     = (int) ($_GET['id'] ?? 0);
$status = trim($_GET['status'] ?? 'completed');

if (!in_array($status, ['pending', 'completed'], true)) {
    $status = 'completed';
}

$pdo  = getPDO();
$stmt = $pdo->prepare('UPDATE inquiries SET status = ? WHERE id = ?');
$stmt->execute([$status, $id]);

csrf_regenerate();
flash('success', 'Inquiry status updated to ' . ucfirst($status) . '.');

$redirect = $_SERVER['HTTP_REFERER'] ?? '/merchant-brothers/admin/inquiries/';
header('Location: ' . $redirect);
exit;
