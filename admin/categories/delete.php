<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo = getPDO();
$id  = (int) ($_GET['id'] ?? 0);

// Verify CSRF token from URL (GET-based delete with token)
$token = $_GET['csrf'] ?? '';
if (!hash_equals(csrf_token(), $token)) {
    flash('error', 'Invalid security token.');
    header('Location: /merchant-brothers/admin/categories/');
    exit;
}

$stmt = $pdo->prepare('SELECT id, name, image FROM categories WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$category = $stmt->fetch();

if (!$category) {
    flash('error', 'Category not found.');
    header('Location: /merchant-brothers/admin/categories/');
    exit;
}

// Check if any products use this category
$usageCheck = $pdo->prepare('SELECT COUNT(*) FROM products WHERE category_id = ?');
$usageCheck->execute([$id]);
if ($usageCheck->fetchColumn() > 0) {
    flash('error', 'Cannot delete: this category has products assigned to it. Reassign or delete the products first.');
    header('Location: /merchant-brothers/admin/categories/');
    exit;
}

// Delete image file
delete_upload($category['image']);

// Delete record
$pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);

csrf_regenerate();
flash('success', "Category \"{$category['name']}\" deleted successfully.");
header('Location: /merchant-brothers/admin/categories/');
exit;
