<?php
$current_page = 'products';

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getPDO();
$id   = (int) ($_GET['id'] ?? 0);
$slug = trim($_GET['slug'] ?? '');

$product = null;

if ($id > 0) {
    $stmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug, sc.name AS sub_category_name, sc.slug AS sub_category_slug
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id
         WHERE p.id = ? AND p.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$id]);
    $product = $stmt->fetch();
} elseif ($slug !== '') {
    $stmt = $pdo->prepare(
        "SELECT p.*, c.name AS category_name, c.slug AS category_slug, sc.name AS sub_category_name, sc.slug AS sub_category_slug
         FROM products p
         LEFT JOIN categories c ON c.id = p.category_id
         LEFT JOIN sub_categories sc ON sc.id = p.sub_category_id
         WHERE p.slug = ? AND p.status = 'active'
         LIMIT 1"
    );
    $stmt->execute([$slug]);
    $product = $stmt->fetch();
}

if (!$product) {
    header("HTTP/1.0 404 Not Found");
    $page_title = 'Product Not Found';
    require_once __DIR__ . '/components/header.php';
    require_once __DIR__ . '/components/navbar.php';
    ?>
    <div class="pt-36 pb-24 bg-gray-50 text-center font-sans">
        <div class="container mx-auto px-6">
            <i class="fa-solid fa-box-open text-6xl text-gray-300 mb-6 block"></i>
            <h1 class="text-3xl font-heading font-bold text-brand-dark mb-4">Product Not Found</h1>
            <p class="text-gray-500 mb-8 max-w-md mx-auto font-subheading">The requested industrial product could not be located in our active catalog.</p>
            <a href="/merchant-brothers/products.php" class="btn-primary inline-flex items-center gap-2 bg-brand-dark text-white px-8 py-3.5 rounded-2xl font-btn font-bold hover:bg-brand-medium transition-colors">
                <span>Browse Products Catalog</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </a>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/components/footer.php';
    exit;
}

$page_title = $product['name'];
$page_desc  = !empty($product['description'])
    ? substr(trim(preg_replace('/\s+/', ' ', strip_tags($product['description']))), 0, 160)
    : 'Technical specs and B2B pricing quote for ' . $product['name'] . ($product['brand'] ? ' by ' . $product['brand'] : '');

$prodSlug      = !empty($product['slug']) ? $product['slug'] : $product['id'];
$canonical_url = (defined('SITE_URL') ? SITE_URL : 'http://localhost/merchant-brothers') . '/product/' . urlencode($prodSlug);

$mainImg = product_image_url($product['image'] ?? '');

$og_image = (strpos($mainImg, 'http') === 0) ? $mainImg : (defined('SITE_URL') ? SITE_URL : 'http://localhost/merchant-brothers') . $mainImg;
$og_type  = 'product';

$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Products', 'url' => '/products.php'],
    ['name' => $product['category_name'] ?? 'Category', 'url' => '/products.php?cat=' . urlencode($product['category_slug'] ?? '')],
    ['name' => $product['name'], 'url' => '/product/' . urlencode($prodSlug)]
];

$schema_product = $product;
$schema_product['image'] = $og_image;

$rawGallery = json_decode($product['gallery'] ?? '[]', true) ?: [];
$mainStem   = pathinfo(parse_url($mainImg, PHP_URL_PATH) ?? '', PATHINFO_FILENAME);
$gallery    = array_values(array_filter($rawGallery, function ($gImg) use ($mainImg, $mainStem) {
    $gUrl  = product_image_url((string)$gImg);
    $gStem = pathinfo(parse_url($gUrl, PHP_URL_PATH) ?? '', PATHINFO_FILENAME);
    return $gUrl !== $mainImg && ($mainStem === '' || $gStem !== $mainStem);
}));

// Company profile & URLs
$bulk_moq        = product_bulk_moq((int)$product['id'], (string)($product['part_number'] ?? ''), (string)($product['slug'] ?? ''), (string)($product['name'] ?? ''));
$company_profile = get_setting('company_profile');
$profile_url     = !empty($company_profile) ? '/merchant-brothers/uploads/' . e($company_profile) : null;
$wa_base_text    = "Hello Merchant Brothers, I am interested in " . $product['name'] . ($product['part_number'] ? " (Part #: " . $product['part_number'] . ")" : "");
$wa_url          = 'https://wa.me/918128464275?text=' . urlencode($bulk_moq > 0 ? $wa_base_text . " | Qty: {$bulk_moq}" : $wa_base_text);
$rfqParams       = [
    'product'  => $product['name'],
    'category' => $product['category_name'] ?? '',
    'brand'    => $product['brand'] ?? '',
    'part'     => $product['part_number'] ?? ''
];
if ($bulk_moq > 0) {
    $rfqParams['qty'] = $bulk_moq;
}
$rfq_url         = '/merchant-brothers/inquiry.php?' . http_build_query($rfqParams);

// Related Products
$relStmt = $pdo->prepare(
    "SELECT p.id, p.name, p.slug, p.part_number, p.image, c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id != ? AND p.status = 'active'
     ORDER BY p.id DESC LIMIT 3"
);
$relStmt->execute([$product['category_id'], $product['id']]);
$relatedProducts = $relStmt->fetchAll();

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

    <!-- ═══════════════════════════════════════════════
         BREADCRUMB & PAGE HEADER
         ═══════════════════════════════════════════════ -->
    <div class="pt-32 pb-10 bg-brand-dark text-white font-sans relative overflow-hidden">
        <div class="container mx-auto px-6 relative z-10 reveal-fade-up">
            <nav class="flex items-center gap-2 text-xs font-subheading text-brand-light/70 mb-4">
                <a href="/merchant-brothers/index.php" class="hover:text-brand-yellow transition-colors">Home</a>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <a href="/merchant-brothers/products.php" class="hover:text-brand-yellow transition-colors">Products</a>
                <?php if (!empty($product['category_name'])): ?>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <a href="/merchant-brothers/products.php?cat=<?= urlencode($product['category_slug'] ?? '') ?>" class="hover:text-brand-yellow transition-colors">
                    <?= e($product['category_name']) ?>
                </a>
                <?php endif; ?>
                <i class="fa-solid fa-chevron-right text-[9px]"></i>
                <span class="text-brand-yellow font-semibold truncate"><?= e($product['name']) ?></span>
            </nav>
            <h1 class="text-3xl md:text-5xl font-heading font-extrabold text-white leading-tight"><?= e($product['name']) ?></h1>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════
         PRODUCT DETAIL SECTION
         ═══════════════════════════════════════════════ -->
    <main class="py-16 bg-gray-50 font-sans">
        <div class="container mx-auto px-6">
            <div class="bg-white rounded-3xl p-8 lg:p-12 shadow-sm border border-gray-200/70 mb-16 reveal-fade-up">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">

                    <!-- Left: Images -->
                    <div>
                        <div class="bg-gray-50 rounded-3xl p-8 border border-gray-200/70 flex items-center justify-center h-80 md:h-96 overflow-hidden mb-6 group img-zoom-wrap">
                            <img id="main-product-img" src="<?= $mainImg ?>" alt="<?= e($product['name']) ?>" fetchpriority="high" loading="eager" decoding="async" class="max-h-full max-w-full object-contain" onerror="this.src='/merchant-brothers/assets/images/placeholder.svg'">
                        </div>

                        <?php if (!empty($gallery)): ?>
                        <div class="flex gap-4 overflow-x-auto pb-2">
                            <div class="w-20 h-20 bg-gray-50 rounded-2xl p-2 border-2 border-brand-dark cursor-pointer shrink-0" onclick="switchImage('<?= $mainImg ?>', this)">
                                <img src="<?= $mainImg ?>" class="w-full h-full object-contain">
                            </div>
                            <?php foreach ($gallery as $gImg): ?>
                            <?php $gSrc = product_image_url($gImg); ?>
                            <div class="w-20 h-20 bg-gray-50 rounded-2xl p-2 border border-gray-200 cursor-pointer shrink-0 hover:border-brand-dark transition-colors" onclick="switchImage('<?= $gSrc ?>', this)">
                                <img src="<?= $gSrc ?>" class="w-full h-full object-contain">
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Right: Product Information -->
                    <div>
                        <div class="inline-block bg-brand-dark text-brand-yellow text-[10px] font-bold px-3 py-1 rounded-full uppercase tracking-widest mb-4 font-subheading">
                            <?= e($product['category_name'] ?? 'Industrial Specialty') ?>
                        </div>

                        <h2 class="text-3xl lg:text-4xl font-heading font-bold text-brand-dark mb-4"><?= e($product['name']) ?></h2>

                        <!-- Specifications Grid -->
                        <div class="bg-brand-medium/5 rounded-2xl p-6 mb-8 border border-brand-medium/10 grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs font-subheading">
                            <?php if (!empty($product['part_number'])): ?>
                            <div>
                                <span class="block font-bold uppercase text-gray-400 text-[10px] tracking-wider mb-1">Part Number</span>
                                <span class="font-bold text-brand-dark font-mono text-sm"><?= e($product['part_number']) ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($product['brand'])): ?>
                            <div>
                                <span class="block font-bold uppercase text-gray-400 text-[10px] tracking-wider mb-1">Manufacturer</span>
                                <span class="font-bold text-brand-dark text-sm"><?= e($product['brand']) ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($product['model'])): ?>
                            <div>
                                <span class="block font-bold uppercase text-gray-400 text-[10px] tracking-wider mb-1">Model Series</span>
                                <span class="font-bold text-brand-dark text-sm"><?= e($product['model']) ?></span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Product Overview -->
                        <div class="mb-8">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 font-subheading">Product Overview &amp; Specifications</h3>
                            <div class="text-gray-700 leading-relaxed text-sm font-manrope whitespace-pre-wrap bg-gray-50 rounded-2xl p-6 border border-gray-200/70">
                                <?= e($product['description'] ?: 'High performance industrial component manufactured to stringent OEM quality standards.') ?>
                            </div>
                        </div>

                        <!-- Applications (Optional) -->
                        <div class="mb-8">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-3 font-subheading">Typical Applications</h3>
                            <div class="flex flex-wrap gap-2 text-xs font-subheading text-gray-700">
                                <span class="bg-gray-100 px-3 py-1.5 rounded-xl border border-gray-200"><i class="fa-solid fa-circle-check text-brand-medium mr-1.5"></i> Factory Automation</span>
                                <span class="bg-gray-100 px-3 py-1.5 rounded-xl border border-gray-200"><i class="fa-solid fa-circle-check text-brand-medium mr-1.5"></i> Heavy Machinery &amp; Assembly</span>
                                <span class="bg-gray-100 px-3 py-1.5 rounded-xl border border-gray-200"><i class="fa-solid fa-circle-check text-brand-medium mr-1.5"></i> Process Plant Integration</span>
                            </div>
                        </div>

                        <!-- Quick Actions Grid -->
                        <div class="space-y-3 pt-4 border-t border-gray-100">
                            <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2 font-subheading">Quick Actions</h3>

                            <?php if ($bulk_moq > 0): ?>
                            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-xs font-subheading text-amber-950 space-y-3" id="bulk-order-notice">
                                <div class="flex items-start gap-2.5">
                                    <i class="fa-solid fa-boxes-stacked text-amber-700 mt-0.5 shrink-0"></i>
                                    <div>
                                        <p class="font-bold text-amber-900">Available for Bulk Orders Only. Minimum Order Quantity (MOQ) Required.</p>
                                        <p class="text-[11px] text-amber-800 mt-0.5">Individual or small-quantity orders below <strong><?= $bulk_moq ?> packs</strong> are not accepted for this fastener.</p>
                                    </div>
                                </div>
                                <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1">
                                    <label for="detail-bulk-qty" class="text-[11px] font-bold uppercase tracking-wider text-amber-900 shrink-0">
                                        Order Quantity (Min <?= $bulk_moq ?>):
                                    </label>
                                    <input id="detail-bulk-qty"
                                           type="number"
                                           min="<?= $bulk_moq ?>"
                                           step="1"
                                           value="<?= $bulk_moq ?>"
                                           data-moq="<?= $bulk_moq ?>"
                                           data-rfq-base="<?= e('/merchant-brothers/inquiry.php?' . http_build_query(['product' => $product['name'], 'category' => $product['category_name'] ?? '', 'brand' => $product['brand'] ?? '', 'part' => $product['part_number'] ?? ''])) ?>"
                                           data-wa-base="<?= e($wa_base_text) ?>"
                                           class="w-full sm:w-36 px-3 py-2 rounded-xl border border-amber-300 bg-white text-brand-dark font-mono font-bold text-xs outline-none focus:ring-2 focus:ring-brand-medium">
                                    <span id="detail-bulk-error" class="hidden text-[11px] text-red-700 font-semibold">
                                        Minimum order quantity is <?= $bulk_moq ?>.
                                    </span>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="flex flex-col sm:flex-row gap-3">
                                <a href="<?= e($rfq_url) ?>"
                                   id="detail-rfq-btn"
                                   class="btn-primary flex-1 bg-brand-yellow text-brand-dark px-6 py-3.5 rounded-2xl font-btn font-bold text-sm text-center hover:bg-brand-dark hover:text-white transition-all shadow-lg flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-paper-plane text-xs"></i>
                                    <span>Request Quote</span>
                                </a>

                                <a href="<?= $wa_url ?>" target="_blank" rel="noopener noreferrer"
                                   id="detail-wa-btn"
                                   class="flex-1 bg-[#25D366] text-white px-6 py-3.5 rounded-2xl font-btn font-bold text-sm text-center hover:bg-[#20b858] transition-all shadow-md flex items-center justify-center gap-2">
                                    <i class="fa-brands fa-whatsapp text-base"></i>
                                    <span>WhatsApp Inquiry</span>
                                </a>
                            </div>

                            <?php if ($profile_url): ?>
                            <a href="<?= e($profile_url) ?>" download
                               class="w-full border border-gray-200 text-gray-700 px-6 py-3 rounded-2xl font-btn font-semibold text-xs text-center hover:bg-gray-100 transition-colors flex items-center justify-center gap-2">
                                <i class="fa-solid fa-file-pdf text-brand-dark"></i>
                                <span>Download Company Profile (PDF)</span>
                            </a>
                            <?php endif; ?>
                        </div>

                    </div>

                </div>
            </div>

            <!-- Related Products -->
            <?php if (!empty($relatedProducts)): ?>
            <div class="reveal-fade-up">
                <h3 class="text-2xl font-heading font-bold text-brand-dark mb-8">Related Industrial Components</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <?php foreach ($relatedProducts as $rIdx => $rProd): ?>
                    <?php
                    $rImg = product_image_url($rProd['image'] ?? '');
                    $rUrl = !empty($rProd['slug'])
                        ? '/merchant-brothers/product.php?slug=' . urlencode($rProd['slug'])
                        : '/merchant-brothers/product.php?id=' . $rProd['id'];
                    ?>
                    <div class="bg-white rounded-3xl border border-gray-200/70 shadow-sm p-6 flex flex-col justify-between hover:shadow-xl transition-all duration-300 reveal-fade-up stagger-<?= ($rIdx % 3) + 1 ?>">
                        <div>
                            <a href="<?= $rUrl ?>" class="block h-44 bg-gray-50 rounded-2xl p-4 flex items-center justify-center mb-4 group img-zoom-wrap">
                                <img src="<?= $rImg ?>" class="max-h-full max-w-full object-contain">
                            </a>
                            <h4 class="font-heading font-bold text-brand-dark text-base mb-1">
                                <a href="<?= $rUrl ?>" class="hover:text-brand-medium transition-colors">
                                    <?= e($rProd['name']) ?>
                                </a>
                            </h4>
                            <p class="text-xs text-brand-medium font-mono font-bold mb-4"><?= e($rProd['part_number'] ?: 'Industrial Part') ?></p>
                        </div>
                        <a href="<?= $rUrl ?>" class="text-xs font-btn font-bold text-brand-dark hover:text-brand-yellow flex items-center justify-between border-t border-gray-100 pt-3">
                            <span>View Specifications</span>
                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </main>

    <script>
    function switchImage(src, el) {
        document.getElementById('main-product-img').src = src;
        const parent = el.parentElement;
        parent.querySelectorAll('div').forEach(d => {
            d.classList.remove('border-2', 'border-brand-dark');
            d.classList.add('border', 'border-gray-200');
        });
        el.classList.remove('border', 'border-gray-200');
        el.classList.add('border-2', 'border-brand-dark');
    }

    (function () {
        const qtyInput = document.getElementById('detail-bulk-qty');
        if (!qtyInput) return;

        const moq = parseInt(qtyInput.dataset.moq || '1', 10);
        const rfqBtn = document.getElementById('detail-rfq-btn');
        const waBtn = document.getElementById('detail-wa-btn');
        const errEl = document.getElementById('detail-bulk-error');
        const rfqBase = qtyInput.dataset.rfqBase || '';
        const waBase = qtyInput.dataset.waBase || '';

        function syncBulkLinks(clamp) {
            let val = parseInt(qtyInput.value, 10);
            const invalid = isNaN(val) || val < moq;
            if (errEl) errEl.classList.toggle('hidden', !invalid);
            qtyInput.classList.toggle('border-red-500', invalid);
            qtyInput.classList.toggle('border-amber-300', !invalid);

            if (clamp && invalid) {
                val = moq;
                qtyInput.value = String(moq);
                if (errEl) errEl.classList.add('hidden');
                qtyInput.classList.remove('border-red-500');
                qtyInput.classList.add('border-amber-300');
            }

            const effectiveQty = (!isNaN(val) && val >= moq) ? val : moq;
            if (rfqBtn && rfqBase) {
                rfqBtn.setAttribute('href', rfqBase + '&qty=' + encodeURIComponent(effectiveQty));
            }
            if (waBtn && waBase) {
                waBtn.setAttribute('href', 'https://wa.me/918128464275?text=' + encodeURIComponent(waBase + ' | Qty: ' + effectiveQty));
            }
            return !invalid;
        }

        qtyInput.addEventListener('input', function () { syncBulkLinks(false); });
        qtyInput.addEventListener('change', function () { syncBulkLinks(true); });

        [rfqBtn, waBtn].forEach(function (btn) {
            if (!btn) return;
            btn.addEventListener('click', function (e) {
                const val = parseInt(qtyInput.value, 10);
                if (isNaN(val) || val < moq) {
                    e.preventDefault();
                    syncBulkLinks(false);
                    qtyInput.focus();
                } else {
                    syncBulkLinks(false);
                }
            });
        });
    })();
    </script>

<?php require_once __DIR__ . '/components/footer.php'; ?>
