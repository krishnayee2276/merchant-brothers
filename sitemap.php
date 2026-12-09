<?php
/**
 * Dynamic Sitemap Generator (sitemap.php / sitemap.xml)
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');

$baseUrl = rtrim(defined('SITE_URL') ? SITE_URL : 'http://localhost/merchant-brothers', '/');

$urls = [];

// Static Pages
$urls[] = ['loc' => $baseUrl . '/index.php', 'lastmod' => date('Y-m-d'), 'changefreq' => 'daily', 'priority' => '1.0'];
$urls[] = ['loc' => $baseUrl . '/about.php', 'lastmod' => date('Y-m-d'), 'changefreq' => 'monthly', 'priority' => '0.8'];
$urls[] = ['loc' => $baseUrl . '/products.php', 'lastmod' => date('Y-m-d'), 'changefreq' => 'daily', 'priority' => '0.9'];
$urls[] = ['loc' => $baseUrl . '/contact.php', 'lastmod' => date('Y-m-d'), 'changefreq' => 'monthly', 'priority' => '0.7'];
$urls[] = ['loc' => $baseUrl . '/inquiry.php', 'lastmod' => date('Y-m-d'), 'changefreq' => 'monthly', 'priority' => '0.7'];

try {
    $pdo = getPDO();

    // 1. Categories
    $stmtCat = $pdo->query("SELECT slug, updated_at FROM categories WHERE status='active'");
    if ($stmtCat) {
        while ($cat = $stmtCat->fetch()) {
            $mod = !empty($cat['updated_at']) ? date('Y-m-d', strtotime($cat['updated_at'])) : date('Y-m-d');
            // Canonical pretty & standard query URLs
            $urls[] = [
                'loc'        => $baseUrl . '/products/' . urlencode($cat['slug']),
                'lastmod'    => $mod,
                'changefreq' => 'weekly',
                'priority'   => '0.8'
            ];
        }
    }

    // 2. Active Products
    $stmtProd = $pdo->query("SELECT slug, id, updated_at FROM products WHERE status='active'");
    if ($stmtProd) {
        while ($prod = $stmtProd->fetch()) {
            $mod = !empty($prod['updated_at']) ? date('Y-m-d', strtotime($prod['updated_at'])) : date('Y-m-d');
            $prodLoc = !empty($prod['slug'])
                ? $baseUrl . '/product/' . urlencode($prod['slug'])
                : $baseUrl . '/product.php?id=' . $prod['id'];

            $urls[] = [
                'loc'        => $prodLoc,
                'lastmod'    => $mod,
                'changefreq' => 'weekly',
                'priority'   => '0.8'
            ];
        }
    }
} catch (\Throwable $t) {
    // Fail gracefully with static URLs if DB query fails
}

// Generate XML
$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($urls as $u) {
    $xml .= '  <url>' . "\n";
    $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . '</loc>' . "\n";
    $xml .= '    <lastmod>' . $u['lastmod'] . '</lastmod>' . "\n";
    $xml .= '    <changefreq>' . $u['changefreq'] . '</changefreq>' . "\n";
    $xml .= '    <priority>' . $u['priority'] . '</priority>' . "\n";
    $xml .= '  </url>' . "\n";
}

$xml .= '</urlset>';

// Save static fallback sitemap.xml
@file_put_contents(__DIR__ . '/sitemap.xml', $xml);

echo $xml;
