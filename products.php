<?php
$current_page = 'products';
$page_title   = 'Products';

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/search_engine.php';

$pdo = getPDO();

// ── Read filters from URL ─────────────────────────────────
// ── Read filters from URL ─────────────────────────────────
$active_cat    = isset($_GET['cat']) ? trim($_GET['cat']) : 'all';
$active_subcat = isset($_GET['subcat']) ? trim($_GET['subcat']) : 'all';
$active_brand  = isset($_GET['brand']) ? trim($_GET['brand']) : 'all';
$sort          = isset($_GET['sort']) ? trim($_GET['sort']) : 'latest';
$search_q      = isset($_GET['q']) ? trim($_GET['q']) : '';
$currentPage   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage       = 24; // 24 Products Per Page for scalability

// ── Fetch active main categories & sub-categories for sidebar ──
$categories = $pdo->query("SELECT id, name, slug FROM categories WHERE status = 'active' ORDER BY sort_order ASC, name ASC")->fetchAll(PDO::FETCH_ASSOC);

$subCategoriesRaw = $pdo->query("SELECT id, category_id, name, slug FROM sub_categories WHERE status = 'active' ORDER BY sort_order ASC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
$subCategoriesByCat = [];
foreach ($subCategoriesRaw as $scItem) {
    $subCategoriesByCat[$scItem['category_id']][] = $scItem;
}

// Auto-expand category if a sub-category is selected
if ($active_subcat !== 'all' && $active_cat === 'all') {
    foreach ($subCategoriesRaw as $scItem) {
        if ($scItem['slug'] === $active_subcat || (string)$scItem['id'] === $active_subcat) {
            foreach ($categories as $cItem) {
                if ($cItem['id'] == $scItem['category_id']) {
                    $active_cat = $cItem['slug'];
                    break;
                }
            }
            break;
        }
    }
}

// Dynamic SEO Title & Description based on active category/sub-category
$catName = 'Industrial Products';
if ($active_subcat !== 'all' && !empty($active_subcat)) {
    foreach ($subCategoriesRaw as $sc) {
        if ($sc['slug'] === $active_subcat || (string)$sc['id'] === $active_subcat) {
            $catName = $sc['name'];
            break;
        }
    }
    $page_title = $catName . ' Catalog';
    $page_desc  = 'Browse ' . $catName . ' components at Merchant Brothers.';
} elseif ($active_cat !== 'all' && !empty($active_cat)) {
    foreach ($categories as $c) {
        if ($c['slug'] === $active_cat || (string)$c['id'] === $active_cat) {
            $catName = $c['name'];
            break;
        }
    }
    $page_title = $catName . ' Catalog';
    $page_desc  = 'Browse ' . $catName . ' components at Merchant Brothers.';
} else {
    $page_title = 'Industrial Product Catalog';
    $page_desc  = 'Explore our full B2B catalog of industrial automation, electrical, and pneumatic machinery components with instant RFQ pricing.';
}

$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Products Catalog', 'url' => '/products.php']
];

// ── Fetch active brands for sidebar ───────────────────────
$brands = $pdo->query("SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand != '' AND status = 'active' ORDER BY brand ASC")->fetchAll(PDO::FETCH_COLUMN);

// ── Build products query ──────────────────────────────────
$excludedProductIds = [128, 129]; // Omit Uniq 100W & 200W LED Flood Light cards from Products page without altering DB records
$searchFallbackUsed = false;

if ($search_q !== '') {
    $searchRes = mb_search_products($pdo, $search_q, [
        'category'       => $active_cat,
        'sub_category'   => $active_subcat,
        'brand'          => $active_brand,
        'exclude_ids'    => $excludedProductIds,
        'allow_fallback' => true,
    ]);
    $allRows            = $searchRes['items'];
    $searchFallbackUsed = !empty($searchRes['is_fallback']);

    // Respect explicit user sort selection; default ('latest') keeps search relevance order
    if ($sort === 'alphabetical' || $sort === 'name_asc') {
        usort($allRows, fn($a, $b) => strcasecmp((string)$a['name'], (string)$b['name']));
    } elseif ($sort === 'name_desc') {
        usort($allRows, fn($a, $b) => strcasecmp((string)$b['name'], (string)$a['name']));
    } elseif ($sort === 'oldest') {
        usort($allRows, fn($a, $b) => strcmp((string)$a['created_at'], (string)$b['created_at']));
    }
} else {
    $where   = ["p.status = 'active'", 'p.id NOT IN (' . implode(',', $excludedProductIds) . ')'];
    $params  = [];

    if ($active_cat !== 'all' && !empty($active_cat)) {
        $where[]  = '(c.slug = ? OR c.id = ?)';
        $params[] = $active_cat;
        $params[] = $active_cat;
    }

    if ($active_subcat !== 'all' && !empty($active_subcat)) {
        $where[]  = '(sc.slug = ? OR sc.id = ?)';
        $params[] = $active_subcat;
        $params[] = $active_subcat;
    }

    if ($active_brand !== 'all' && !empty($active_brand)) {
        $where[]  = 'p.brand = ?';
        $params[] = $active_brand;
    }

    $whereClause = implode(' AND ', $where);

    // Sorting logic
    $orderBy = 'p.created_at DESC';
    if ($sort === 'alphabetical' || $sort === 'name_asc') {
        $orderBy = 'p.name ASC';
    } elseif ($sort === 'name_desc') {
        $orderBy = 'p.name DESC';
    } elseif ($sort === 'oldest') {
        $orderBy = 'p.created_at ASC';
    }

    // Fetch matching active products and group configured size-variant series (E40 Collets IDs 103-115, Viton Cords IDs 95-101)
    $sql = "SELECT p.id, p.name, p.slug, p.brand, p.model, p.part_number, p.image, p.description, p.created_at, 
                   c.name AS category_name, c.slug AS category_slug,
                   sc.name AS sub_category_name, sc.slug AS sub_category_slug
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id
            WHERE $whereClause
            ORDER BY $orderBy";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $allRows = $stmt->fetchAll();
}

$variantGroupsConfig = [
    'e40_collet' => [
        'title'          => 'Precision Spring Collet E40',
        'subtitle'       => '15–20 Micron TIR',
        'summary'        => 'E40 spring clamping collet (4–20 mm bores, 15–20 Micron TIR) for lathe and milling chucks.',
        'select_label'   => 'Select Bore Size',
        'prompt_text'    => 'Please select a bore size first.',
        'option_suffix'  => ' Bore',
        'unselected_txt' => '13 Sizes',
        'generic_prod'   => 'Precision Spring Collet E40 (15-20 Micron)',
        'matcher'        => function (array $row): bool {
            $id = (int)$row['id'];
            return ($id >= 103 && $id <= 115) || strpos($row['name'], 'Precision Spring Collet E40') === 0;
        },
    ],
    'viton_cord' => [
        'title'          => 'Viton (FKM) Extruded O-Ring Cord',
        'subtitle'       => '70–80 Shore A',
        'summary'        => 'Extruded Viton (FKM fluoroelastomer) industrial O-ring cord stock (2–10 mm, 0°C to +230°C).',
        'select_label'   => 'Select Cord Diameter',
        'prompt_text'    => 'Please select a cord diameter first.',
        'option_suffix'  => ' Cord',
        'unselected_txt' => '7 Sizes',
        'generic_prod'   => 'Viton (FKM) Extruded O-Ring Cord (70-80 Shore A)',
        'matcher'        => function (array $row): bool {
            $id = (int)$row['id'];
            return ($id >= 95 && $id <= 101) || strpos($row['name'], 'Viton (FKM) Extruded O-Ring Cord') === 0;
        },
    ],
];

$displayItems   = [];
$groupVariants  = [];
$groupSlotIdxs  = [];

foreach ($allRows as $row) {
    $matchedGroup = null;
    foreach ($variantGroupsConfig as $gKey => $gCfg) {
        if ($gCfg['matcher']($row)) {
            $matchedGroup = $gKey;
            break;
        }
    }

    if ($matchedGroup !== null) {
        $sizeMm = 0;
        if (preg_match('/(\d+)\s*mm/i', $row['model'] ?: $row['name'], $sm)) {
            $sizeMm = (int)$sm[1];
        }
        $row['_size_mm'] = $sizeMm;
        $groupVariants[$matchedGroup][] = $row;
        if (!isset($groupSlotIdxs[$matchedGroup])) {
            $groupSlotIdxs[$matchedGroup] = count($displayItems);
            $displayItems[] = null;
        }
    } else {
        $displayItems[] = $row;
    }
}

foreach ($groupSlotIdxs as $gKey => $slotIdx) {
    $variants = $groupVariants[$gKey];
    if (count($variants) > 1) {
        usort($variants, function ($a, $b) {
            return $a['_size_mm'] <=> $b['_size_mm'];
        });
        $cfg = $variantGroupsConfig[$gKey];

        // Prefer first variant with a verified uploaded image over placeholder.svg
        $seriesImage = $variants[0]['image'] ?? '';
        foreach ($variants as $v) {
            $imgVal = trim((string)($v['image'] ?? ''));
            if ($imgVal !== '' && stripos($imgVal, 'placeholder') === false) {
                $seriesImage = $imgVal;
                break;
            }
        }

        $groupedCard = $variants[0];
        $groupedCard['image']           = $seriesImage;
        $groupedCard['_group_key']      = $gKey;
        $groupedCard['_group_meta']     = $cfg;
        $groupedCard['_variants']       = array_map(function ($v) {
            $vDetailUrl = !empty($v['slug'])
                ? '/merchant-brothers/product.php?slug=' . urlencode($v['slug'])
                : '/merchant-brothers/product.php?id=' . $v['id'];
            $vRfqUrl = '/merchant-brothers/inquiry.php?' . http_build_query([
                'product'  => $v['name'],
                'category' => $v['category_name'] ?? '',
                'brand'    => $v['brand'] ?? '',
                'part'     => $v['part_number'] ?? ''
            ]);
            return [
                'id'          => (int)$v['id'],
                'size_mm'     => (int)$v['_size_mm'],
                'label'       => $v['_size_mm'] . ' mm',
                'name'        => $v['name'],
                'model'       => $v['model'],
                'part_number' => $v['part_number'],
                'detail_url'  => $vDetailUrl,
                'rfq_url'     => $vRfqUrl,
            ];
        }, $variants);
        $displayItems[$slotIdx] = $groupedCard;
    } else {
        $displayItems[$slotIdx] = $variants[0];
    }
}

$totalProducts = count($displayItems);
$totalPages    = (int)ceil($totalProducts / $perPage);
$currentPage   = min($currentPage, max(1, $totalPages));
$offset        = max(0, ($currentPage - 1) * $perPage);
$products      = array_slice($displayItems, $offset, $perPage);

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

    <!-- ═══════════════════════════════════════════════
         PAGE HEADER
         ═══════════════════════════════════════════════ -->
    <div class="pt-32 pb-16 bg-brand-dark text-white text-center relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-b from-black/20 to-brand-dark"></div>
        <div class="container mx-auto px-6 relative z-10 reveal-fade-up">
            <span class="inline-block px-3 py-1 rounded-full bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-3 border border-white/10">
                OEM Parts &amp; Equipment
            </span>
            <h1 class="text-4xl md:text-5xl font-heading font-extrabold mb-4">Industrial Products Catalog</h1>
            <p class="text-brand-light/80 max-w-2xl mx-auto font-subheading text-base mb-6">
                Browse our comprehensive catalog of automation components, electrical switchgear, and heavy industrial machinery parts.
            </p>

            <!-- Product Catalogs Downloads (PART 4) -->
            <div class="inline-flex flex-col sm:flex-row items-center gap-3 bg-white/5 border border-white/10 p-3 rounded-2xl backdrop-blur-sm">
                <span class="text-xs font-subheading uppercase tracking-wider text-brand-yellow font-bold px-3">
                    Product Catalogs:
                </span>
                <div class="flex flex-wrap items-center gap-3">
                    <?php if (doc_exists('company-profile-domestic.pdf')): ?>
                    <a href="/merchant-brothers/assets/docs/company-profile-domestic.pdf"
                       download="Merchant-Brothers-Domestic-Catalog.pdf"
                       target="_blank"
                       class="inline-flex items-center gap-2 bg-white/10 hover:bg-brand-yellow hover:text-brand-dark text-white border border-white/20 px-4 py-2 rounded-xl font-bold text-xs transition-all">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span>Download Domestic Catalog</span>
                    </a>
                    <?php endif; ?>

                    <?php if (doc_exists('import-catalog.pdf')): ?>
                    <a href="/merchant-brothers/assets/docs/import-catalog.pdf"
                       download="Merchant-Brothers-Import-Catalog.pdf"
                       target="_blank"
                       class="inline-flex items-center gap-2 bg-white/10 hover:bg-brand-yellow hover:text-brand-dark text-white border border-white/20 px-4 py-2 rounded-xl font-bold text-xs transition-all">
                        <i class="fa-solid fa-file-pdf"></i>
                        <span>Download Import Catalog</span>
                    </a>
                    <?php endif; ?>

                    <?php if (!doc_exists('company-profile-domestic.pdf') && !doc_exists('import-catalog.pdf')): ?>
                    <span class="text-xs text-white/50 italic px-2">PDF Catalogs Available Upon Request</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════
         MAIN CONTENT – SIDEBAR + PRODUCT GRID
         ═══════════════════════════════════════════════ -->
    <main class="py-12 bg-gray-50 font-sans" id="products-main-section">
        <div class="container mx-auto px-6 flex flex-col lg:flex-row gap-10">

            <!-- ── Sidebar Filters ──────────────────────── -->
            <aside class="lg:w-1/4 shrink-0" id="products-sidebar">
                <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-200/70 lg:sticky lg:top-28 space-y-8">

                    <!-- Search Input with Live AJAX -->
                    <div>
                        <h3 class="text-base font-heading font-bold mb-3 text-brand-dark flex items-center gap-2">
                            <i class="fa-solid fa-magnifying-glass text-brand-yellow"></i> Search Catalog
                        </h3>
                        <form action="/merchant-brothers/products.php" method="GET" class="relative" id="search-form">
                            <?php if ($active_cat !== 'all'): ?>
                            <input type="hidden" name="cat" value="<?= e($active_cat) ?>">
                            <?php endif; ?>
                            <?php if ($active_brand !== 'all'): ?>
                            <input type="hidden" name="brand" value="<?= e($active_brand) ?>">
                            <?php endif; ?>
                            <div class="relative">
                                <input type="text" id="ajax-search-input" name="q" value="<?= e($search_q) ?>"
                                       placeholder="Part name, brand, spec, SKU..."
                                       autocomplete="off"
                                       aria-autocomplete="list"
                                       aria-controls="ajax-results"
                                       class="form-input-premium w-full pl-10 pr-9 py-3 rounded-2xl text-xs font-medium focus:outline-none">
                                <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-xs pointer-events-none"></i>
                                <button type="button"
                                        id="ajax-search-clear"
                                        aria-label="Clear search"
                                        class="<?= $search_q === '' ? 'hidden' : '' ?> absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-full text-gray-400 hover:text-brand-dark hover:bg-gray-100 flex items-center justify-center transition-colors">
                                    <i class="fa-solid fa-xmark text-[11px]"></i>
                                </button>
                            </div>

                            <!-- Live AJAX Search Results Dropdown -->
                            <div id="ajax-results"
                                 role="listbox"
                                 class="hidden absolute left-0 top-full mt-2 w-full lg:w-[390px] xl:w-[420px] max-w-[calc(100vw-2.5rem)] bg-white border border-gray-200 rounded-2xl shadow-2xl z-50 max-h-[65vh] sm:max-h-96 overflow-y-auto overscroll-contain divide-y divide-gray-100"></div>
                        </form>
                    </div>

                    <!-- Categories Filter -->
                    <div>
                        <h3 class="text-base font-heading font-bold mb-3 text-brand-dark flex items-center justify-between">
                            <span class="flex items-center gap-2"><i class="fa-solid fa-layer-group text-brand-yellow"></i> Categories</span>
                        </h3>
                        <div class="space-y-1.5 font-subheading text-xs">
                            <?php
                            $catAllUrl = '/merchant-brothers/products.php';
                            $isAllResetActive = ($active_cat === 'all' && $active_subcat === 'all' && $active_brand === 'all' && $search_q === '' && $currentPage === 1);
                            ?>
                            <a href="<?= e($catAllUrl) ?>"
                               id="all-categories-reset"
                               data-reset-all-categories
                               class="flex items-center space-x-3 px-3 py-2.5 rounded-xl transition-all cursor-pointer <?= $isAllResetActive ? 'bg-brand-dark text-white font-bold shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-brand-dark font-medium' ?>">
                                <i class="fa-solid fa-boxes-stacked text-[11px] <?= $isAllResetActive ? 'text-brand-yellow' : 'text-gray-400' ?>"></i>
                                <span>All Categories</span>
                            </a>
                            <?php foreach ($categories as $cat): ?>
                            <?php
                            $isCatActive = ($active_cat === $cat['slug'] || (string)$active_cat === (string)$cat['id']);
                            $cParams = $_GET;
                            $cParams['cat'] = $cat['slug'];
                            unset($cParams['subcat'], $cParams['page']);
                            $cUrl = '/merchant-brothers/products.php?' . http_build_query($cParams);
                            $catSubs = $subCategoriesByCat[$cat['id']] ?? [];
                            ?>
                            <div class="space-y-1">
                                <a href="<?= e($cUrl) ?>"
                                   class="flex items-center justify-between px-3 py-2.5 rounded-xl transition-all <?= $isCatActive ? 'bg-brand-dark text-white font-bold shadow-sm' : 'text-gray-700 hover:bg-gray-100 hover:text-brand-dark' ?>">
                                    <div class="flex items-center space-x-2.5 truncate">
                                        <i class="fa-solid fa-folder<?= $isCatActive ? '-open text-brand-yellow' : ' text-gray-400' ?> text-[11px]"></i>
                                        <span class="truncate"><?= e($cat['name']) ?></span>
                                    </div>
                                    <?php if (!empty($catSubs)): ?>
                                    <i class="fa-solid fa-chevron-down text-[9px] opacity-60 transition-transform <?= $isCatActive ? 'rotate-180 text-brand-yellow' : '' ?>"></i>
                                    <?php endif; ?>
                                </a>

                                <?php if ($isCatActive && !empty($catSubs)): ?>
                                <div class="pl-4 pr-1 py-1 space-y-1 border-l-2 border-brand-medium/30 ml-3">
                                    <?php foreach ($catSubs as $sc): ?>
                                    <?php
                                    $isSubActive = ($active_subcat === $sc['slug'] || (string)$active_subcat === (string)$sc['id']);
                                    $scParams = $_GET;
                                    $scParams['cat'] = $cat['slug'];
                                    $scParams['subcat'] = $sc['slug'];
                                    unset($scParams['page']);
                                    $scUrl = '/merchant-brothers/products.php?' . http_build_query($scParams);
                                    ?>
                                    <a href="<?= e($scUrl) ?>"
                                       class="flex items-center space-x-2 px-2.5 py-1.5 rounded-lg text-[11px] transition-colors <?= $isSubActive ? 'bg-brand-medium/20 text-brand-dark font-bold' : 'text-gray-600 hover:text-brand-dark hover:bg-gray-100' ?>">
                                        <i class="fa-solid fa-angle-right text-[9px] <?= $isSubActive ? 'text-brand-dark' : 'text-gray-300' ?>"></i>
                                        <span class="truncate"><?= e($sc['name']) ?></span>
                                    </a>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Brands Filter -->
                    <?php if (!empty($brands)): ?>
                    <div>
                        <h3 class="text-base font-heading font-bold mb-3 text-brand-dark flex items-center gap-2">
                            <i class="fa-solid fa-copyright text-brand-yellow"></i> Brands
                        </h3>
                        <div class="space-y-1 max-h-48 overflow-y-auto pr-1 font-subheading text-xs">
                            <?php
                            $bParamsAll = $_GET;
                            unset($bParamsAll['brand'], $bParamsAll['page']);
                            $bAllUrl = '/merchant-brothers/products.php' . (!empty($bParamsAll) ? '?' . http_build_query($bParamsAll) : '');
                            ?>
                            <a href="<?= e($bAllUrl) ?>"
                               class="block px-3 py-2 rounded-xl font-semibold transition-all <?= $active_brand === 'all' ? 'bg-brand-medium/10 text-brand-dark font-bold' : 'text-gray-600 hover:text-brand-medium' ?>">
                                All Brands
                            </a>
                            <?php foreach ($brands as $bName): ?>
                            <?php
                            $bParams = $_GET;
                            $bParams['brand'] = $bName;
                            unset($bParams['page']);
                            $bUrl = '/merchant-brothers/products.php?' . http_build_query($bParams);
                            ?>
                            <a href="<?= e($bUrl) ?>"
                               class="block px-3 py-2 rounded-xl font-medium transition-all <?= $active_brand === $bName ? 'bg-brand-medium/10 text-brand-dark font-bold' : 'text-gray-600 hover:text-brand-medium' ?>">
                                <?= e($bName) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="bg-brand-dark text-white p-5 rounded-2xl">
                        <h4 class="font-heading font-bold text-brand-yellow mb-1 text-xs uppercase tracking-wider">Custom Parts Support</h4>
                        <p class="text-xs text-brand-light/70 mb-3 leading-relaxed">Can't find your exact part number?</p>
                        <a href="/merchant-brothers/inquiry.php"
                           class="btn-primary inline-flex items-center gap-2 bg-brand-yellow text-brand-dark px-4 py-2 rounded-xl text-xs font-btn font-bold hover:bg-white transition-all">
                            <span>Submit Specs RFQ</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>

                </div>
            </aside>

            <!-- ── Product Grid Area ──────────────────────── -->
            <div class="lg:w-3/4" id="products-grid-area">

                <!-- Controls Bar: Results Count + Sorting -->
                <div class="flex flex-col sm:flex-row justify-between items-center mb-8 gap-4 bg-white p-4 px-6 rounded-2xl border border-gray-200/70 shadow-sm">
                    <p class="text-xs text-gray-500 font-subheading">
                        Showing <span class="font-bold text-brand-dark font-mono"><?= count($products) ?></span> of <span class="font-bold text-brand-dark font-mono"><?= $totalProducts ?></span> Industrial Products
                    </p>

                    <!-- Sort Form -->
                    <form action="/merchant-brothers/products.php" method="GET" class="flex items-center gap-2">
                        <?php foreach ($_GET as $k => $v): ?>
                            <?php if ($k !== 'sort' && $k !== 'page'): ?>
                            <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <label class="text-xs font-bold text-gray-400 uppercase tracking-wider whitespace-nowrap font-subheading">Sort By:</label>
                        <select name="sort"
                                class="bg-gray-50 border border-gray-200 text-gray-800 text-xs rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-brand-medium font-medium cursor-pointer">
                            <option value="latest" <?= $sort === 'latest' ? 'selected' : '' ?>>Latest Added</option>
                            <option value="alphabetical" <?= ($sort === 'alphabetical' || $sort === 'name_asc') ? 'selected' : '' ?>>Name (A - Z)</option>
                            <option value="name_desc" <?= $sort === 'name_desc' ? 'selected' : '' ?>>Name (Z - A)</option>
                            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                        </select>
                    </form>
                </div>

                <?php if ($search_q !== '' && $searchFallbackUsed && !empty($products)): ?>
                <div class="mb-6 bg-amber-50/90 border border-amber-200/80 text-amber-900 rounded-2xl px-5 py-3.5 text-xs font-subheading flex flex-col sm:flex-row sm:items-center justify-between gap-2 shadow-sm">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-info text-amber-600 shrink-0"></i>
                        <span>No exact match found for <strong class="font-bold">"<?= e($search_q) ?>"</strong>. Showing closely related products available in our catalog.</span>
                    </div>
                    <a href="/merchant-brothers/products.php" class="text-brand-dark font-bold hover:text-brand-medium underline underline-offset-2 shrink-0">
                        View All Products
                    </a>
                </div>
                <?php endif; ?>

                <!-- Product Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($products as $pIdx => $prod): ?>
                    <?php
                    $imgSrc = product_image_url($prod['image'] ?? '');
                    $pUrl = !empty($prod['slug'])
                        ? '/merchant-brothers/product.php?slug=' . urlencode($prod['slug'])
                        : '/merchant-brothers/product.php?id=' . $prod['id'];
                    $bulkMoq = product_bulk_moq((int)$prod['id'], (string)($prod['part_number'] ?? ''), (string)($prod['slug'] ?? ''), (string)($prod['name'] ?? ''));
                    $rfqQuery = [
                        'product'  => $prod['name'],
                        'category' => $prod['category_name'] ?? '',
                        'brand'    => $prod['brand'] ?? '',
                        'part'     => $prod['part_number'] ?? ''
                    ];
                    if ($bulkMoq > 0) {
                        $rfqQuery['qty'] = $bulkMoq;
                    }
                    $rfqUrl = '/merchant-brothers/inquiry.php?' . http_build_query($rfqQuery);
                    ?>
                    <?php if (!empty($prod['_group_key']) && !empty($prod['_group_meta'])): ?>
                    <?php
                    $gKey  = $prod['_group_key'];
                    $gMeta = $prod['_group_meta'];
                    $genericRfqUrl = '/merchant-brothers/inquiry.php?' . http_build_query([
                        'product'  => $gMeta['generic_prod'],
                        'category' => $prod['category_name'] ?? '',
                        'brand'    => $prod['brand'] ?? ''
                    ]);
                    ?>
                    <div class="product-card bg-white rounded-3xl border border-gray-200/70 shadow-sm overflow-hidden group flex flex-col justify-between hover:shadow-xl transition-all duration-300 reveal-fade-up stagger-<?= ($pIdx % 3) + 1 ?>"
                         data-grouped-variant-card
                         data-variant-group="<?= e($gKey) ?>"
                         data-selected-product-id=""
                         data-default-rfq-url="<?= e($genericRfqUrl) ?>"
                         data-unselected-text="<?= e($gMeta['unselected_txt']) ?>"
                         data-unselected-title="<?= e($gMeta['select_label']) ?>">
                        <div>
                            <a href="#select-variant" data-variant-link class="h-52 overflow-hidden relative bg-gray-50 flex items-center justify-center pt-10 px-6 pb-4 border-b border-gray-100">
                                <img class="product-img max-h-full max-w-full object-contain"
                                     src="<?= $imgSrc ?>"
                                     alt="<?= e($gMeta['title']) ?>"
                                     loading="lazy"
                                     decoding="async"
                                     onerror="this.src='/merchant-brothers/assets/images/placeholder.svg'">
                                <div class="absolute top-3 left-3 bg-brand-dark text-brand-yellow text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest font-subheading flex items-center gap-1.5 shadow-md max-w-[85%] truncate">
                                    <span><?= e($prod['category_name'] ?? 'General') ?></span>
                                    <?php if (!empty($prod['sub_category_name'])): ?>
                                    <span class="text-white/50">•</span>
                                    <span class="text-white font-normal truncate"><?= e($prod['sub_category_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="p-6">
                                <h3 class="text-base font-heading font-bold text-brand-dark mb-1 leading-snug">
                                    <a href="#select-variant" data-variant-link class="hover:text-brand-medium transition-colors">
                                        <?= e($gMeta['title']) ?>
                                    </a>
                                </h3>
                                <p class="text-xs text-gray-400 mb-2 font-subheading font-medium">
                                    <?= e($prod['brand'] ?? 'Standard Specification') ?> • <?= e($gMeta['subtitle']) ?>
                                </p>
                                <p class="text-xs text-gray-500 line-clamp-2 leading-relaxed font-body mb-3">
                                    <?= e($gMeta['summary']) ?>
                                </p>
                                <div>
                                    <label class="sr-only" for="variant-select-<?= e($gKey) ?>-<?= $pIdx ?>"><?= e($gMeta['select_label']) ?></label>
                                    <select id="variant-select-<?= e($gKey) ?>-<?= $pIdx ?>"
                                            aria-label="<?= e($gMeta['select_label']) ?>"
                                            class="variant-group-select w-full bg-gray-50 border border-gray-200 text-gray-800 text-xs rounded-xl px-3 py-2 outline-none focus:ring-2 focus:ring-brand-medium focus:border-brand-medium font-subheading font-semibold cursor-pointer transition-all">
                                        <option value="" selected><?= e($gMeta['select_label']) ?></option>
                                        <?php foreach ($prod['_variants'] as $variant): ?>
                                        <option value="<?= $variant['id'] ?>"
                                                data-variant-id="<?= $variant['id'] ?>"
                                                data-size="<?= e($variant['label']) ?>"
                                                data-part="<?= e($variant['part_number']) ?>"
                                                data-detail-url="<?= e($variant['detail_url']) ?>"
                                                data-rfq-url="<?= e($variant['rfq_url']) ?>">
                                            <?= e($variant['label'] . $gMeta['option_suffix']) ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <p class="hidden text-[11px] text-amber-600 font-subheading font-medium mt-1" data-variant-prompt>
                                        <?= e($gMeta['prompt_text']) ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="px-6 pb-6 pt-0">
                            <div class="flex flex-col gap-3 border-t border-gray-100 pt-4">
                                <div class="flex items-start justify-between gap-2 min-w-0">
                                    <span class="text-[10px] font-subheading font-bold uppercase tracking-wider text-gray-400 shrink-0 pt-0.5">Part #</span>
                                    <span class="text-brand-medium font-bold font-mono text-xs text-right break-words min-w-0" data-variant-part-display title="<?= e($gMeta['select_label']) ?>">
                                        <?= e($gMeta['unselected_txt']) ?>
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-1.5 w-full">
                                    <a href="#select-variant"
                                       data-variant-link
                                       data-variant-details-btn
                                       aria-disabled="true"
                                       class="min-h-[44px] inline-flex items-center justify-center px-2.5 py-2 rounded-xl border border-gray-200 text-gray-400 text-[11px] xl:text-xs font-btn font-semibold transition-all shrink-0">
                                        Details
                                    </a>
                                    <a href="<?= e($genericRfqUrl) ?>"
                                       data-variant-rfq
                                       class="btn-primary flex-1 min-w-[118px] bg-brand-dark text-white px-2.5 xl:px-3.5 py-2 rounded-xl hover:bg-brand-yellow hover:text-brand-dark transition-all text-[11px] xl:text-xs font-btn font-bold flex items-center justify-center gap-1.5">
                                        <span>Request Quote</span>
                                        <i class="fa-solid fa-paper-plane text-[10px] shrink-0"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="product-card bg-white rounded-3xl border border-gray-200/70 shadow-sm overflow-hidden group flex flex-col justify-between hover:shadow-xl transition-all duration-300 reveal-fade-up stagger-<?= ($pIdx % 3) + 1 ?>">
                        <div>
                            <a href="<?= $pUrl ?>" class="h-52 overflow-hidden relative bg-gray-50 flex items-center justify-center pt-10 px-6 pb-4 border-b border-gray-100">
                                <img class="product-img max-h-full max-w-full object-contain"
                                     src="<?= $imgSrc ?>"
                                     alt="<?= e($prod['name']) ?>"
                                     loading="lazy"
                                     decoding="async"
                                     onerror="this.src='/merchant-brothers/assets/images/placeholder.svg'">
                                <div class="absolute top-3 left-3 bg-brand-dark text-brand-yellow text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest font-subheading flex items-center gap-1.5 shadow-md max-w-[85%] truncate">
                                    <span><?= e($prod['category_name'] ?? 'General') ?></span>
                                    <?php if (!empty($prod['sub_category_name'])): ?>
                                    <span class="text-white/50">•</span>
                                    <span class="text-white font-normal truncate"><?= e($prod['sub_category_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <div class="p-6">
                                <h3 class="text-base font-heading font-bold text-brand-dark mb-1 leading-snug">
                                    <a href="<?= $pUrl ?>" class="hover:text-brand-medium transition-colors">
                                        <?= e($prod['name']) ?>
                                    </a>
                                </h3>
                                <?php if (!empty($prod['brand']) || !empty($prod['model'])): ?>
                                <p class="text-xs text-gray-400 mb-3 font-subheading font-medium">
                                    <?= e($prod['brand'] ?? '') ?> <?= e($prod['model'] ?? '') ?>
                                </p>
                                <?php endif; ?>
                                <?php
                                $rawDesc = trim(preg_replace('/\s+/', ' ', strip_tags($prod['description'] ?? '')));
                                if (preg_match('/^Standard-precision E40 spring clamping collet[^)]*\)\s*with\s*(\d+\s*mm)\s*internal bore capacity\s*and\s*([^.,]+?)\s+for\s+(.+)$/i', $rawDesc, $colletMatch)) {
                                    $cardDesc = "{$colletMatch[1]} Bore ({$colletMatch[2]}) — E40 spring clamping collet for {$colletMatch[3]}";
                                } else {
                                    $cardDesc = $rawDesc;
                                }
                                $cardDescSnippet = mb_strlen($cardDesc, 'UTF-8') > 115
                                    ? rtrim(mb_substr($cardDesc, 0, 112, 'UTF-8')) . '...'
                                    : $cardDesc;
                                ?>
                                <p class="text-xs text-gray-500 line-clamp-2 leading-relaxed font-body">
                                    <?= e($cardDescSnippet) ?>
                                </p>
                            </div>
                        </div>
                        <div class="px-6 pb-6 pt-0">
                            <div class="flex flex-col gap-3 border-t border-gray-100 pt-4">
                                <div class="flex items-start justify-between gap-2 min-w-0">
                                    <span class="text-[10px] font-subheading font-bold uppercase tracking-wider text-gray-400 shrink-0 pt-0.5">Part #</span>
                                    <span class="text-brand-medium font-bold font-mono text-xs text-right break-words min-w-0" title="<?= e($prod['part_number'] ?: 'MB-PART') ?>">
                                        <?= e($prod['part_number'] ?: 'MB-PART') ?>
                                    </span>
                                </div>
                                <div class="w-full">
                                    <a href="<?= e($rfqUrl) ?>"
                                       class="btn-primary w-full bg-brand-dark text-white px-4 py-2 rounded-xl hover:bg-brand-yellow hover:text-brand-dark transition-all text-xs font-btn font-bold flex items-center justify-center gap-1.5">
                                        <span>Request Quote</span>
                                        <i class="fa-solid fa-paper-plane text-[10px] shrink-0"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endforeach; ?>

                    <?php if (empty($products)): ?>
                    <div class="col-span-full bg-white p-12 rounded-3xl text-center border border-gray-200/70 shadow-sm">
                        <i class="fa-solid fa-boxes-stacked text-5xl text-gray-300 mb-4 block"></i>
                        <h3 class="text-xl font-heading font-bold text-gray-800 mb-2">No Matching Products</h3>
                        <p class="text-sm text-gray-400 mb-6 font-subheading">There are no active catalog items matching your filter selection.</p>
                        <a href="/merchant-brothers/products.php" class="btn-primary inline-flex items-center gap-2 bg-brand-dark text-white px-6 py-3 rounded-xl font-btn font-bold text-xs hover:bg-brand-medium transition-colors">
                            <span>Reset Catalog Filters</span>
                            <i class="fa-solid fa-rotate-right text-xs"></i>
                        </a>
                    </div>
                    <?php endif; ?>
                </div><!-- /grid -->

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div class="mt-12 flex justify-center items-center gap-2">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php
                        $query = $_GET;
                        $query['page'] = $i;
                        $pageUrl = '/merchant-brothers/products.php?' . http_build_query($query);
                        ?>
                        <a href="<?= e($pageUrl) ?>"
                           class="w-10 h-10 rounded-xl flex items-center justify-center font-bold text-xs font-mono transition-all <?= $i === $currentPage ? 'bg-brand-dark text-white shadow-md' : 'bg-white border border-gray-200 text-gray-600 hover:border-brand-medium hover:text-brand-medium' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>

            </div><!-- /product grid area -->
        </div>
    </main>

    <!-- Live AJAX Search & Filter Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const mainSection = document.getElementById('products-main-section');
        if (!mainSection) return;

        let liveSearchClickAttached = false;
        let searchAbortController = null;

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function initLiveSearch() {
            const input    = document.getElementById('ajax-search-input');
            const results  = document.getElementById('ajax-results');
            const clearBtn = document.getElementById('ajax-search-clear');
            const form     = document.getElementById('search-form');

            if (!input || !results) return;

            let debounceTimer;
            let activeIndex = -1;

            function syncClearBtn() {
                if (!clearBtn) return;
                clearBtn.classList.toggle('hidden', input.value.trim().length === 0);
            }
            syncClearBtn();

            function highlightOption(newIdx) {
                const items = results.querySelectorAll('[data-suggestion-item]');
                if (!items.length) {
                    activeIndex = -1;
                    return;
                }
                if (newIdx < 0) newIdx = items.length - 1;
                if (newIdx >= items.length) newIdx = 0;
                items.forEach((el, idx) => {
                    el.classList.toggle('bg-brand-dark/5', idx === newIdx);
                });
                activeIndex = newIdx;
                items[newIdx].scrollIntoView({ block: 'nearest' });
            }

            function runLiveSearch(query) {
                if (searchAbortController) {
                    searchAbortController.abort();
                }
                searchAbortController = new AbortController();

                fetch('/merchant-brothers/ajax_search.php?scope=products&q=' + encodeURIComponent(query), {
                    signal: searchAbortController.signal
                })
                    .then(res => res.json())
                    .then(data => {
                        activeIndex = -1;
                        if (data.results && data.results.length > 0) {
                            let html = '';
                            if (data.is_fallback) {
                                html += `
                                    <div class="px-3.5 py-2 bg-amber-50/90 text-[11px] text-amber-900 font-subheading font-medium flex items-center gap-2">
                                        <i class="fa-solid fa-sparkles text-amber-600 text-[10px]"></i>
                                        <span>Closely related products for "${escapeHtml(query)}"</span>
                                    </div>`;
                            }
                            data.results.forEach(item => {
                                const brandText = (item.brand && item.brand !== 'Standard Specification') ? item.brand : '';
                                const partText  = item.part_number || item.model || '';
                                const catText   = item.category_name || '';
                                const metaBits  = [brandText, catText].filter(Boolean).join(' • ');
                                const specLine  = item.spec_snippet
                                    ? `<p class="text-[11px] text-gray-500 truncate mt-0.5">${item.spec_snippet}</p>`
                                    : '';

                                html += `
                                    <a href="${item.url}"
                                       role="option"
                                       data-suggestion-item
                                       class="flex items-start gap-3 p-3 hover:bg-gray-50 transition-colors focus:outline-none">
                                        <img src="${item.image}"
                                             alt="${item.name}"
                                             onerror="this.src='/merchant-brothers/assets/images/placeholder.svg'"
                                             class="w-11 h-11 object-contain rounded-xl bg-gray-50 border border-gray-100 p-1 shrink-0 mt-0.5">
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-heading font-bold text-brand-dark line-clamp-2 leading-snug">${item.name}</p>
                                            <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                                ${partText ? `<span class="inline-block bg-brand-dark/5 text-brand-dark font-mono text-[10px] font-semibold px-1.5 py-0.5 rounded">${partText}</span>` : ''}
                                                ${metaBits ? `<span class="text-[10px] text-gray-500 font-subheading truncate">${metaBits}</span>` : ''}
                                            </div>
                                            ${specLine}
                                        </div>
                                    </a>`;
                            });

                            const totalLabel = data.total && data.total > data.results.length
                                ? `View all ${data.total} matching results`
                                : `Filter catalog by "${escapeHtml(query)}"`;
                            html += `
                                <button type="button"
                                        data-submit-search
                                        class="w-full px-3.5 py-2.5 bg-gray-50 hover:bg-brand-dark hover:text-white text-brand-dark text-xs font-btn font-bold flex items-center justify-between transition-colors sticky bottom-0">
                                    <span class="truncate">${totalLabel}</span>
                                    <i class="fa-solid fa-arrow-right text-[10px] shrink-0 ml-2"></i>
                                </button>`;

                            results.innerHTML = html;
                            results.classList.remove('hidden');

                            const submitBtn = results.querySelector('[data-submit-search]');
                            if (submitBtn && form) {
                                submitBtn.addEventListener('click', function () {
                                    results.classList.add('hidden');
                                    form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
                                });
                            }
                        } else {
                            results.innerHTML = '<div class="p-4 text-xs text-gray-400 text-center">No matching products found for "' + escapeHtml(query) + '"</div>';
                            results.classList.remove('hidden');
                        }
                    })
                    .catch(err => {
                        if (err && err.name === 'AbortError') return;
                        results.classList.add('hidden');
                    });
            }

            input.addEventListener('input', function () {
                clearTimeout(debounceTimer);
                syncClearBtn();
                const query = input.value.trim();

                if (query.length < 1) {
                    if (searchAbortController) searchAbortController.abort();
                    results.classList.add('hidden');
                    results.innerHTML = '';
                    return;
                }

                debounceTimer = setTimeout(function () {
                    runLiveSearch(query);
                }, 160);
            });

            input.addEventListener('focus', function () {
                const query = input.value.trim();
                if (query.length >= 1) {
                    if (results.innerHTML.trim() !== '') {
                        results.classList.remove('hidden');
                    } else {
                        runLiveSearch(query);
                    }
                }
            });

            input.addEventListener('keydown', function (e) {
                if (results.classList.contains('hidden')) return;
                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    highlightOption(activeIndex + 1);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    highlightOption(activeIndex - 1);
                } else if (e.key === 'Enter' && activeIndex >= 0) {
                    const items = results.querySelectorAll('[data-suggestion-item]');
                    if (items[activeIndex]) {
                        e.preventDefault();
                        window.location.href = items[activeIndex].getAttribute('href');
                    }
                } else if (e.key === 'Escape') {
                    results.classList.add('hidden');
                    activeIndex = -1;
                }
            });

            if (clearBtn) {
                clearBtn.addEventListener('click', function () {
                    input.value = '';
                    syncClearBtn();
                    results.classList.add('hidden');
                    results.innerHTML = '';
                    input.focus();
                    if (window.location.search.includes('q=')) {
                        fetchFilterResults('/merchant-brothers/products.php', true, true);
                    }
                });
            }

            if (!liveSearchClickAttached) {
                document.addEventListener('click', function (e) {
                    const curInput = document.getElementById('ajax-search-input');
                    const curResults = document.getElementById('ajax-results');
                    if (curInput && curResults && !curInput.contains(e.target) && !curResults.contains(e.target)) {
                        curResults.classList.add('hidden');
                    }
                });
                liveSearchClickAttached = true;
            }
        }

        initLiveSearch();

        // AJAX Filtering without page refresh or scroll reset
        window.fetchFilterResults = function (url, pushState = true, forceScrollTop = false) {
            const gridArea = document.getElementById('products-grid-area');
            const sidebarArea = document.getElementById('products-sidebar');

            if (gridArea) {
                gridArea.classList.add('opacity-50', 'pointer-events-none', 'transition-opacity', 'duration-200');
            }

            fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function (res) {
                if (!res.ok) {
                    throw new Error('Server response error');
                }
                return res.text();
            })
            .then(function (htmlText) {
                const parser = new DOMParser();
                const doc = parser.parseFromString(htmlText, 'text/html');

                const newGrid = doc.getElementById('products-grid-area');
                const newSidebar = doc.getElementById('products-sidebar');

                if (newGrid && gridArea) {
                    gridArea.innerHTML = newGrid.innerHTML;
                    gridArea.classList.remove('opacity-50', 'pointer-events-none');

                    // Immediately reveal newly injected product cards so they never stay hidden at opacity: 0
                    requestAnimationFrame(function () {
                        gridArea.querySelectorAll('.reveal-fade-up').forEach(function (el) {
                            el.classList.add('visible');
                        });
                        if (typeof window.observeRevealElements === 'function') {
                            window.observeRevealElements(gridArea);
                        }
                    });
                }

                if (newSidebar && sidebarArea) {
                    sidebarArea.innerHTML = newSidebar.innerHTML;
                    initLiveSearch();
                }

                if (doc.title) {
                    document.title = doc.title;
                }

                // Smooth scroll to top of product listing (always when resetting via All Categories, otherwise if scrolled past)
                const scrollTarget = gridArea || mainSection;
                const listingTop = Math.max(0, scrollTarget.getBoundingClientRect().top + window.pageYOffset - 105);
                if (forceScrollTop || window.pageYOffset > listingTop + 120) {
                    window.scrollTo({ top: listingTop, behavior: 'smooth' });
                }

                if (pushState) {
                    history.pushState({ url: url }, '', url);
                }
            })
            .catch(function () {
                if (gridArea) {
                    gridArea.classList.remove('opacity-50', 'pointer-events-none');
                    let errNotice = document.getElementById('ajax-filter-error');
                    if (!errNotice) {
                        errNotice = document.createElement('div');
                        errNotice.id = 'ajax-filter-error';
                        errNotice.className = 'mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl text-xs flex items-center justify-between shadow-sm';
                        gridArea.prepend(errNotice);
                    }
                    errNotice.innerHTML = `
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-red-500"></i>
                            <span>Unable to load catalog results. Please check your connection.</span>
                        </div>
                        <button type="button" onclick="fetchFilterResults('${url}', false)" class="px-3 py-1 bg-red-600 hover:bg-red-700 text-white font-bold rounded-xl text-xs transition-colors">
                            Retry
                        </button>
                    `;
                }
            });
        };

        // Intercept grouped variant guard clicks and Category / Subcategory / Brand / Pagination / Clear filter clicks
        mainSection.addEventListener('click', function (e) {
            const variantAction = e.target.closest('[data-grouped-variant-card] [data-variant-link], [data-grouped-variant-card] [data-variant-rfq]');
            if (variantAction) {
                const card = variantAction.closest('[data-grouped-variant-card]');
                const select = card ? card.querySelector('.variant-group-select') : null;
                if (select && !select.value) {
                    e.preventDefault();
                    const prompt = card.querySelector('[data-variant-prompt]');
                    if (prompt) prompt.classList.remove('hidden');
                    select.classList.add('ring-2', 'ring-brand-yellow', 'border-brand-yellow');
                    select.focus();
                }
                return;
            }

            const link = e.target.closest('a');
            if (!link) return;

            const href = link.getAttribute('href');
            if (!href) return;

            if (
                href.includes('.pdf') ||
                href.includes('inquiry.php') ||
                href.includes('product.php') ||
                href.startsWith('mailto:') ||
                href.startsWith('tel:') ||
                link.target === '_blank'
            ) {
                return;
            }

            if (
                href.includes('products.php') ||
                href.startsWith('/merchant-brothers/products') ||
                href.startsWith('/products/')
            ) {
                e.preventDefault();
                const isAllReset = link.hasAttribute('data-reset-all-categories');
                if (isAllReset) {
                    const searchInput = document.getElementById('ajax-search-input');
                    const ajaxResults = document.getElementById('ajax-results');
                    if (searchInput) searchInput.value = '';
                    if (ajaxResults) {
                        ajaxResults.classList.add('hidden');
                        ajaxResults.innerHTML = '';
                    }
                }
                fetchFilterResults(href, true, isAllReset);
            }
        });

        // Intercept Search Form Submit
        mainSection.addEventListener('submit', function (e) {
            const form = e.target.closest('form');
            if (form && (form.id === 'search-form' || (form.action && form.action.includes('products.php')))) {
                e.preventDefault();
                const ajaxResults = document.getElementById('ajax-results');
                if (ajaxResults) ajaxResults.classList.add('hidden');

                const formData = new FormData(form);
                const params = new URLSearchParams(formData);
                const baseUrl = form.action.split('?')[0];
                const url = baseUrl + '?' + params.toString();
                fetchFilterResults(url, true);
            }
        });

        // Handle grouped variant dropdown change & Sort dropdown change
        mainSection.addEventListener('change', function (e) {
            if (e.target && e.target.classList.contains('variant-group-select')) {
                const select = e.target;
                const card = select.closest('[data-grouped-variant-card]');
                if (!card) return;

                const opt = select.options[select.selectedIndex];
                const prompt = card.querySelector('[data-variant-prompt]');
                const partDisplay = card.querySelector('[data-variant-part-display]');
                const rfqBtn = card.querySelector('[data-variant-rfq]');
                const links = card.querySelectorAll('[data-variant-link]');

                if (opt && opt.value) {
                    card.dataset.selectedProductId = opt.dataset.variantId || opt.value;
                    if (prompt) prompt.classList.add('hidden');
                    select.classList.remove('ring-2', 'ring-brand-yellow', 'border-brand-yellow');

                    if (partDisplay) {
                        partDisplay.textContent = opt.dataset.part || '';
                        partDisplay.setAttribute('title', opt.dataset.part || '');
                    }

                    const detailUrl = opt.dataset.detailUrl || '#select-variant';
                    links.forEach(function (a) {
                        a.setAttribute('href', detailUrl);
                        if (a.hasAttribute('data-variant-details-btn')) {
                            a.removeAttribute('aria-disabled');
                            a.classList.remove('text-gray-400');
                            a.classList.add('text-brand-dark', 'hover:border-brand-medium', 'hover:text-brand-medium');
                        }
                    });

                    if (rfqBtn && opt.dataset.rfqUrl) {
                        rfqBtn.setAttribute('href', opt.dataset.rfqUrl);
                    }
                } else {
                    card.dataset.selectedProductId = '';
                    if (partDisplay) {
                        partDisplay.textContent = card.dataset.unselectedText || 'Select Size';
                        partDisplay.setAttribute('title', card.dataset.unselectedTitle || 'Select Size');
                    }

                    links.forEach(function (a) {
                        a.setAttribute('href', '#select-variant');
                        if (a.hasAttribute('data-variant-details-btn')) {
                            a.setAttribute('aria-disabled', 'true');
                            a.classList.add('text-gray-400');
                            a.classList.remove('text-brand-dark', 'hover:border-brand-medium', 'hover:text-brand-medium');
                        }
                    });

                    if (rfqBtn) {
                        rfqBtn.setAttribute('href', card.dataset.defaultRfqUrl || '/merchant-brothers/inquiry.php');
                    }
                }
                return;
            }

            if (e.target && e.target.name === 'sort') {
                const form = e.target.form;
                if (form) {
                    e.preventDefault();
                    const formData = new FormData(form);
                    const params = new URLSearchParams(formData);
                    const url = form.action + '?' + params.toString();
                    fetchFilterResults(url, true);
                }
            }
        });

        // Handle Browser History (Back / Forward)
        window.addEventListener('popstate', function () {
            fetchFilterResults(location.href, false);
        });
    });
    </script>

<?php require_once __DIR__ . '/components/footer.php'; ?>
