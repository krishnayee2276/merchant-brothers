<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

admin_session_start();
require_auth();

$pdo    = getPDO();
$action = trim($_REQUEST['action'] ?? '');
$id     = (int) ($_REQUEST['id'] ?? 0);
$isAjax = !empty($_REQUEST['ajax']) || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

if (!csrf_verify()) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Invalid security token.']);
        exit;
    }
    flash('error', 'Invalid or expired security token.');
    header('Location: /merchant-brothers/admin/notifications/');
    exit;
}

ensure_notifications_table($pdo);

if ($action === 'open' && $id > 0) {
    $stmt = $pdo->prepare('SELECT id, type, reference_id FROM admin_notifications WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $notif = $stmt->fetch();
    if (!$notif) {
        flash('error', 'Notification not found.');
        header('Location: /merchant-brothers/admin/notifications/');
        exit;
    }

    $pdo->prepare('UPDATE admin_notifications SET is_read = 1 WHERE id = ?')->execute([$id]);
    $refId = (int) $notif['reference_id'];

    if ($notif['type'] === 'contact') {
        $chk = $pdo->prepare('SELECT id FROM contact_messages WHERE id = ? LIMIT 1');
        $chk->execute([$refId]);
        if (!$chk->fetch()) {
            flash('warning', 'The referenced contact message no longer exists.');
            header('Location: /merchant-brothers/admin/notifications/');
            exit;
        }
        $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$refId]);
        header('Location: /merchant-brothers/admin/contact/view.php?id=' . $refId);
        exit;
    }

    $chk = $pdo->prepare('SELECT id FROM inquiries WHERE id = ? LIMIT 1');
    $chk->execute([$refId]);
    if (!$chk->fetch()) {
        flash('warning', 'The referenced RFQ inquiry no longer exists.');
        header('Location: /merchant-brothers/admin/notifications/');
        exit;
    }
    $pdo->prepare('UPDATE inquiries SET is_read = 1 WHERE id = ?')->execute([$refId]);
    header('Location: /merchant-brothers/admin/inquiries/view.php?id=' . $refId);
    exit;
}

if ($action === 'mark_read' && $id > 0) {
    $pdo->prepare('UPDATE admin_notifications SET is_read = 1 WHERE id = ?')->execute([$id]);
    $unreadCount = get_unread_notifications_count($pdo);
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'unread' => $unreadCount]);
        exit;
    }
    flash('success', 'Notification marked as read.');
} elseif ($action === 'mark_all_read') {
    $pdo->exec('UPDATE admin_notifications SET is_read = 1 WHERE is_read = 0');
    $unreadCount = 0;
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'unread' => 0]);
        exit;
    }
    flash('success', 'All notifications marked as read.');
} elseif ($action === 'delete' && $id > 0) {
    $pdo->prepare('DELETE FROM admin_notifications WHERE id = ?')->execute([$id]);
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => true, 'unread' => get_unread_notifications_count($pdo)]);
        exit;
    }
    flash('success', 'Notification removed.');
} else {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid notification action.']);
        exit;
    }
}

$redirect = $_SERVER['HTTP_REFERER'] ?? '/merchant-brothers/admin/notifications/';
header('Location: ' . $redirect);
exit;
