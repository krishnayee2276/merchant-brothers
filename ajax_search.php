<?php
header('Content-Type: application/json');

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/search_engine.php';

$q      = trim((string)($_GET['q'] ?? ''));
$cat    = trim((string)($_GET['cat'] ?? 'all'));
$subcat = trim((string)($_GET['subcat'] ?? 'all'));
$brand  = trim((string)($_GET['brand'] ?? 'all'));
$scope  = trim((string)($_GET['scope'] ?? ''));

if (mb_strlen($q, 'UTF-8') < 1) {
    echo json_encode(['results' => [], 'total' => 0, 'is_fallback' => false]);
    exit;
}

try {
    $pdo = getPDO();
    $excludeIds = ($scope === 'products') ? [128, 129] : [];

    $search = mb_search_products($pdo, $q, [
        'category'       => $cat,
        'sub_category'   => $subcat,
        'brand'          => $brand,
        'exclude_ids'    => $excludeIds,
        'limit'          => 10,
        'allow_fallback' => true,
    ]);

    $results = [];
    foreach ($search['items'] as $item) {
        $imgSrc = product_image_url($item['image'] ?? '');
        $results[] = [
            'id'                => (int)$item['id'],
            'name'              => e((string)$item['name']),
            'slug'              => e((string)$item['slug']),
            'brand'             => e((string)($item['brand'] ?? '')),
            'model'             => e((string)($item['model'] ?? '')),
            'part_number'       => e((string)($item['part_number'] ?? '')),
            'category_name'     => e((string)($item['category_name'] ?? '')),
            'sub_category_name' => e((string)($item['sub_category_name'] ?? '')),
            'spec_snippet'      => e((string)($item['_spec_snippet'] ?? '')),
            'is_related'        => !empty($item['_is_related']),
            'image'             => $imgSrc,
            'url'               => !empty($item['slug'])
                ? '/merchant-brothers/product.php?slug=' . urlencode((string)$item['slug'])
                : '/merchant-brothers/product.php?id=' . (int)$item['id'],
        ];
    }

    echo json_encode([
        'results'     => $results,
        'total'       => (int)$search['total'],
        'is_fallback' => !empty($search['is_fallback']),
        'query'       => e($q),
    ]);
} catch (\Throwable $e) {
    echo json_encode(['results' => [], 'total' => 0, 'is_fallback' => false, 'error' => 'Search error']);
}
