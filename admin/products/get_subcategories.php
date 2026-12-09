<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
admin_session_start();
require_auth();

header('Content-Type: application/json');

$pdo = getPDO();
$catId = (int)($_GET['category_id'] ?? 0);

if ($catId <= 0) {
    echo json_encode([]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, slug FROM sub_categories WHERE category_id = ? AND status = 'active' ORDER BY sort_order ASC, name ASC");
$stmt->execute([$catId]);
$subs = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($subs);
