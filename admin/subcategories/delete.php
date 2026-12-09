<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo   = getPDO();
$id    = (int) ($_GET['id'] ?? 0);
$token = $_GET['csrf'] ?? '';

if (!hash_equals(csrf_token(), $token)) {
    flash('error', 'Invalid security token.');
    header('Location: /merchant-brothers/admin/subcategories/');
    exit;
}

if ($id > 0) {
    $stmt = $pdo->prepare('DELETE FROM sub_categories WHERE id = ?');
    $stmt->execute([$id]);
    csrf_regenerate();
    flash('success', 'Sub-category deleted successfully.');
}

header('Location: /merchant-brothers/admin/subcategories/');
exit;
