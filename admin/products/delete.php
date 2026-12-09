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
    header('Location: /merchant-brothers/admin/products/');
    exit;
}

$stmt = $pdo->prepare('SELECT id, name, image, gallery FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Product not found.');
    header('Location: /merchant-brothers/admin/products/');
    exit;
}

// Delete main image
delete_upload($product['image']);

// Delete gallery images
$gallery = json_decode($product['gallery'] ?? '[]', true) ?: [];
foreach ($gallery as $gImg) { delete_upload($gImg); }

$pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);

csrf_regenerate();
flash('success', "Product \"{$product['name']}\" deleted.");
header('Location: /merchant-brothers/admin/products/');
exit;
