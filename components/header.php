<?php
/**
 * components/header.php
 * Reusable Enterprise SEO Architecture, Structured Data, Open Graph,
 * Google Fonts, Tailwind configuration, and Accessibility system.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

$db_site_name = get_setting('site_name', 'Merchant Brothers');
$site_favicon = get_setting('site_favicon');
$site_logo    = get_setting('site_logo');

$baseUrl = rtrim(defined('SITE_URL') ? SITE_URL : 'http://localhost/merchant-brothers', '/');

// Dynamic Title
$page_title = $page_title ?? $db_site_name;
$full_title = ($page_title !== $db_site_name)
    ? e($page_title) . ' | ' . e($db_site_name)
    : e($db_site_name) . ' – Authorized B2B Industrial Automation & Machinery Components';

// Dynamic Meta Description
$page_desc = $page_desc ?? 'Merchant Brothers is a leading B2B distributor of industrial automation PLCs, electrical drives, pneumatic valves, and heavy machinery components.';

// Dynamic Canonical URL
$currentPath   = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$canonical_url = $canonical_url ?? ($baseUrl . ($currentPath ?: '/index.php'));

// Open Graph & Twitter Image
$defaultOgImg = !empty($site_logo) ? $baseUrl . '/uploads/' . $site_logo : $baseUrl . '/assets/images/logo.png';
$og_image     = $og_image ?? $defaultOgImg;
$og_type      = $og_type ?? 'website';

// Organization Schema Data
$orgSchema = [
    '@context' => 'https://schema.org',
    '@type'    => 'Organization',
    'name'     => $db_site_name,
    'url'      => $baseUrl,
    'logo'     => $defaultOgImg,
    'description' => 'Premier B2B stockist & distributor for industrial automation, electrical, and pneumatic machinery components.',
    'address'  => [
        '@type'           => 'PostalAddress',
        'streetAddress'   => 'FF-23, Kanku Complex, Opp. Welcome Party Plot, Modhera Road',
        'addressLocality' => 'Mehsana',
        'addressRegion'   => 'Gujarat',
        'postalCode'      => '384002',
        'addressCountry'  => 'IN'
    ],
    'contactPoint' => [
        '@type'             => 'ContactPoint',
        'telephone'         => '+91-8128464275',
        'contactType'       => 'sales & customer service',
        'availableLanguage' => ['English', 'Hindi', 'Gujarati']
    ]
];
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $full_title ?></title>
    
    <!-- Primary Technical SEO Meta Tags -->
    <meta name="description" content="<?= e($page_desc) ?>">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= e($canonical_url) ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="<?= e($og_type) ?>">
    <meta property="og:site_name" content="<?= e($db_site_name) ?>">
    <meta property="og:url" content="<?= e($canonical_url) ?>">
    <meta property="og:title" content="<?= $full_title ?>">
    <meta property="og:description" content="<?= e($page_desc) ?>">
    <meta property="og:image" content="<?= e($og_image) ?>">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $full_title ?>">
    <meta name="twitter:description" content="<?= e($page_desc) ?>">
    <meta name="twitter:image" content="<?= e($og_image) ?>">

    <!-- Favicon -->
    <?php if (!empty($site_favicon)): ?>
    <link rel="icon" href="/merchant-brothers/uploads/<?= e($site_favicon) ?>">
    <?php else: ?>
    <link rel="icon" href="/merchant-brothers/assets/images/logo.png">
    <?php endif; ?>

    <!-- Preconnect & Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&family=Sora:wght@400;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome (loaded asynchronously) -->
    <script>
        window.FontAwesomeConfig = { autoReplaceSvg: 'nest' };
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js" crossorigin="anonymous" referrerpolicy="no-referrer" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Tailwind Config – Brand Colours & Typography -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            dark:   '#164A41',
                            medium: '#4D774E',
                            light:  '#9DC88D',
                            yellow: '#F1B24A',
                        }
                    },
                    fontFamily: {
                        heading:    ['Space Grotesk', 'Sora', 'sans-serif'],
                        space:      ['Space Grotesk', 'sans-serif'],
                        sora:       ['Sora', 'sans-serif'],
                        subheading: ['Manrope', 'sans-serif'],
                        manrope:    ['Manrope', 'sans-serif'],
                        body:       ['Manrope', 'sans-serif'],
                        sans:       ['Manrope', 'sans-serif'],
                        btn:        ['Inter', 'sans-serif'],
                        nav:        ['Inter', 'sans-serif'],
                        inter:      ['Inter', 'sans-serif']
                    },
                    boxShadow: {
                        'premium': '0 20px 40px -15px rgba(22, 74, 65, 0.12)',
                        'glow':    '0 0 25px rgba(241, 178, 74, 0.3)',
                        'hover':   '0 30px 60px -12px rgba(22, 74, 65, 0.18)'
                    }
                }
            }
        }
    </script>

    <!-- Custom Stylesheet -->
    <link rel="stylesheet" href="/merchant-brothers/assets/css/style.css">

    <!-- Schema.org Organization Structured Data -->
    <script type="application/ld+json">
    <?= json_encode($orgSchema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
    </script>

    <!-- Schema.org BreadcrumbList Structured Data -->
    <?php if (!empty($schema_breadcrumbs)): ?>
    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type'    => 'BreadcrumbList',
        'itemListElement' => array_map(function($item, $idx) use ($baseUrl) {
            return [
                '@type'    => 'ListItem',
                'position' => $idx + 1,
                'name'     => $item['name'],
                'item'     => (strpos($item['url'], 'http') === 0) ? $item['url'] : $baseUrl . $item['url']
            ];
        }, $schema_breadcrumbs, array_keys($schema_breadcrumbs))
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
    </script>
    <?php endif; ?>

    <!-- Schema.org Product Structured Data -->
    <?php if (!empty($schema_product)): ?>
    <script type="application/ld+json">
    <?= json_encode([
        '@context' => 'https://schema.org',
        '@type'    => 'Product',
        'name'     => $schema_product['name'],
        'image'    => $schema_product['image'] ?? $og_image,
        'description' => $schema_product['description'] ?? $page_desc,
        'sku'      => $schema_product['part_number'] ?? $schema_product['id'] ?? '',
        'mpn'      => $schema_product['model'] ?? '',
        'brand'    => [
            '@type' => 'Brand',
            'name'  => $schema_product['brand'] ?? $db_site_name
        ],
        'offers'   => [
            '@type'         => 'Offer',
            'url'           => $canonical_url,
            'priceCurrency' => 'INR',
            'price'         => '0.00',
            'availability'  => 'https://schema.org/InStock',
            'itemCondition' => 'https://schema.org/NewCondition'
        ]
    ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) ?>
    </script>
    <?php endif; ?>
</head>
<body class="bg-white font-sans text-gray-900 selection:bg-brand-yellow/30 selection:text-brand-dark antialiased">
