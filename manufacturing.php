<?php
/**
 * manufacturing.php – Industrial Lighting Manufacturing Range
 * Merchant Brothers
 */
$page_title       = 'Merchant Brothers | Industrial Lighting Manufacturing';
$meta_description = 'Merchant Brothers manufactures high-performance industrial lighting solutions including slim flood lights, back choke lights, street lights, high bay lights, stadium lights, and specialized series for commercial and industrial applications.';
$current_page     = 'manufacturing';

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';

$base_rfq_url = '/merchant-brothers/inquiry.php';
$catalog_url  = 'assets/docs/merchantbrothers_Housing.pdf';

// Verified Manufacturing Product Families Data
$families = [
    [
        'id'          => 'premium-slim',
        'name'        => 'Premium Slim Flood Light',
        'series'      => 'Premium Slim',
        'image'       => '/merchant-brothers/assets/images/manufacturing/premium-slim-flood-light.webp',
        'wattages'    => ['30W', '50W', '100W', '150W', '200W'],
        'models_cnt'  => 5,
        'summary'     => '30W / 50W / 100W / 150W / 200W',
        'desc'        => 'Ultra-slim profile engineered for high lumen output and compact mounting in industrial facilities.'
    ],
    [
        'id'          => 'back-choke',
        'name'        => 'Back Choke Flood Light',
        'series'      => 'Back Choke',
        'image'       => '/merchant-brothers/assets/images/manufacturing/back-choke-flood-light.webp',
        'wattages'    => ['50W', '100W', '150W', '200W', '300W', '400W'],
        'models_cnt'  => 6,
        'summary'     => '50W / 100W / 150W / 200W / 300W / 400W',
        'desc'        => 'Heavy-duty back choke housing constructed for continuous high-wattage perimeter & area lighting.'
    ],
    [
        'id'          => 'street-oval',
        'name'        => 'Street Light – Oval Lens Model',
        'series'      => 'Street Light',
        'image'       => '/merchant-brothers/assets/images/manufacturing/street-light-oval.webp',
        'wattages'    => ['24W', '36W', '50W', '100W'],
        'models_cnt'  => 4,
        'summary'     => '24W / 36W / 50W / 100W',
        'desc'        => 'Precision oval optic lens design providing uniform light distribution across roadways and industrial driveways.'
    ],
    [
        'id'          => 'street-glass',
        'name'        => 'Street Light – Glass Model',
        'series'      => 'Street Light',
        'image'       => '/merchant-brothers/assets/images/manufacturing/street-light-glass.webp',
        'wattages'    => ['24W', '36W', '50W', '72W', '100W', '120W', '150W', '180W'],
        'models_cnt'  => 8,
        'summary'     => '24W / 36W / 50W / 72W / 100W / 120W / 150W / 180W',
        'desc'        => 'Toughened glass front cover streetlight series offering superior thermal protection and outdoor weather resistance.'
    ],
    [
        'id'          => 'highbay-glass',
        'name'        => 'High Bay Light – Glass Model',
        'series'      => 'High Bay',
        'image'       => '/merchant-brothers/assets/images/manufacturing/high-bay-glass.webp',
        'wattages'    => ['100W', '200W'],
        'models_cnt'  => 2,
        'summary'     => '100W / 200W',
        'desc'        => 'Industrial glass-encased high bay fixture tailored for high-ceiling warehouses and assembly bays.'
    ],
    [
        'id'          => 'highbay-lens',
        'name'        => 'High Bay Light – Lens Model',
        'series'      => 'High Bay',
        'image'       => '/merchant-brothers/assets/images/manufacturing/high-bay-lens.webp',
        'wattages'    => ['100W', '200W'],
        'models_cnt'  => 2,
        'summary'     => '100W / 200W',
        'desc'        => 'Optical lens high bay solution delivering focused beam angles for manufacturing plants and logistics centers.'
    ],
    [
        'id'          => 'stadium-light',
        'name'        => 'Stadium Light',
        'series'      => 'Stadium',
        'image'       => '/merchant-brothers/assets/images/manufacturing/stadium-light.webp',
        'wattages'    => ['240W', '480W', '720W', '960W'],
        'models_cnt'  => 4,
        'summary'     => '240W / 480W / 720W / 960W',
        'desc'        => 'Extreme high-mast illumination system engineered for large sports complexes, ports, and outdoor arenas.'
    ],
    [
        'id'          => 'dhurandhar',
        'name'        => 'Dhurandhar Series',
        'series'      => 'Dhurandhar',
        'image'       => '/merchant-brothers/assets/images/manufacturing/dhurandhar-series.webp',
        'wattages'    => ['50W', '100W', '150W', '200W'],
        'models_cnt'  => 4,
        'summary'     => '50W / 100W / 150W / 200W',
        'desc'        => 'Heavy-duty signature industrial flood light series designed for rugged, harsh industrial environments.'
    ],
    [
        'id'          => 'sudarshan',
        'name'        => 'Sudarshan Series',
        'series'      => 'Sudarshan',
        'image'       => '/merchant-brothers/assets/images/manufacturing/sudarshan-series.webp',
        'wattages'    => ['50W', '100W', '150W', '200W'],
        'models_cnt'  => 4,
        'summary'     => '50W / 100W / 150W / 200W',
        'desc'        => 'High-efficiency industrial area lighting series with robust heat dissipation and mounting versatility.'
    ],
    [
        'id'          => 'neo',
        'name'        => 'Neo Series',
        'series'      => 'Neo',
        'image'       => '/merchant-brothers/assets/images/manufacturing/neo-series.webp',
        'wattages'    => ['30W', '50W', '100W', '150W'],
        'models_cnt'  => 4,
        'summary'     => '30W / 50W / 100W / 150W',
        'desc'        => 'Modern compact flood lighting series optimized for architectural facades, factory yards, and commercial spaces.'
    ],
];
?>

    <!-- ═══════════════════════════════════════════════
         PAGE HERO
         ═══════════════════════════════════════════════ -->
    <section class="pt-32 pb-16 bg-brand-dark text-white relative overflow-hidden font-sans">
        <div class="absolute inset-0 bg-gradient-to-b from-black/30 via-transparent to-brand-dark pointer-events-none"></div>
        <div class="container mx-auto px-6 relative z-10">

            <!-- Breadcrumb -->
            <nav class="flex items-center gap-2 text-xs text-brand-light/70 font-subheading uppercase tracking-wider mb-6">
                <a href="/merchant-brothers/index.php" class="hover:text-brand-yellow transition-colors">Home</a>
                <span>/</span>
                <span class="text-brand-yellow font-semibold">Manufacturing</span>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5 reveal-fade-up">
                    <span class="inline-block px-3.5 py-1 rounded-full bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest border border-white/10 font-semibold">
                        IN-HOUSE MANUFACTURING
                    </span>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-heading font-extrabold leading-tight">
                        Industrial Lighting Manufacturing
                    </h1>
                    <p class="text-brand-light/85 max-w-xl font-subheading text-base leading-relaxed">
                        Merchant Brothers manufactures industrial lighting solutions for industrial, commercial and outdoor applications.
                    </p>

                    <div class="pt-3 flex flex-wrap items-center gap-4">
                        <a href="<?= e($base_rfq_url . '?product=' . urlencode('Industrial Lighting Manufacturing')) ?>"
                           class="btn-primary inline-flex items-center gap-2.5 bg-brand-yellow text-brand-dark px-7 py-3.5 rounded-full font-btn font-bold text-sm hover:bg-white transition-all shadow-glow">
                            <span>Request a Quote</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>

                        <?php if (file_exists(__DIR__ . '/assets/docs/merchantbrothers_Housing.pdf')): ?>
                        <a href="assets/docs/merchantbrothers_Housing.pdf"
                           download="Merchant-Brothers-Lighting-Catalog.pdf"
                           target="_blank"
                           class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 text-white border border-white/15 px-6 py-3.5 rounded-full font-btn font-bold text-sm transition-all">
                            <i class="fa-solid fa-file-pdf text-brand-yellow text-sm"></i>
                            <span>Download Lighting Catalog</span>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="lg:col-span-5 reveal-fade-up stagger-2">
                    <div class="relative bg-white/5 border border-white/10 rounded-3xl p-6 backdrop-blur-md shadow-2xl flex items-center justify-center">
                        <img src="/merchant-brothers/assets/images/manufacturing/premium-slim-flood-light.webp"
                             alt="Merchant Brothers Premium Slim Flood Light"
                             width="450"
                             height="340"
                             class="w-full h-64 sm:h-72 object-contain hover:scale-105 transition-transform duration-500">
                        <div class="absolute bottom-4 left-4 bg-brand-dark/90 text-brand-yellow text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full border border-brand-yellow/30">
                            Featured Manufactured Product
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         OUR MANUFACTURED LIGHTING RANGE & FILTERS
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-gray-50 font-sans border-t border-gray-200/60" id="lighting-range">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-12 reveal-fade-up">
                <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                    Product Families
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-3">
                    Our Manufactured Lighting Range
                </h2>
                <p class="text-gray-600 font-manrope text-base max-w-2xl mx-auto">
                    Browse our complete line of industrial, street, high bay, stadium, and specialized flood lighting series built to factory standards.
                </p>
            </div>

            <!-- Interactive Filters Bar -->
            <div class="bg-white p-4 sm:p-5 rounded-2xl border border-gray-200/80 shadow-sm mb-10 max-w-5xl mx-auto reveal-fade-up">
                <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
                    
                    <!-- Filter by Series -->
                    <div class="flex items-center gap-2 overflow-x-auto pb-2 md:pb-0 scrollbar-none text-xs font-subheading">
                        <span class="text-gray-400 font-bold uppercase tracking-wider text-[11px] shrink-0 mr-1">
                            <i class="fa-solid fa-filter text-brand-medium"></i> Series:
                        </span>
                        <button type="button" class="filter-btn active-filter px-3.5 py-2 rounded-xl border border-gray-200 shrink-0 transition-all font-semibold" data-filter-type="series" data-value="all">
                            All Series
                        </button>
                        <button type="button" class="filter-btn px-3.5 py-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 shrink-0 transition-all font-medium" data-filter-type="series" data-value="Premium Slim">
                            Premium Slim
                        </button>
                        <button type="button" class="filter-btn px-3.5 py-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 shrink-0 transition-all font-medium" data-filter-type="series" data-value="Back Choke">
                            Back Choke
                        </button>
                        <button type="button" class="filter-btn px-3.5 py-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 shrink-0 transition-all font-medium" data-filter-type="series" data-value="Street Light">
                            Street Light
                        </button>
                        <button type="button" class="filter-btn px-3.5 py-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 shrink-0 transition-all font-medium" data-filter-type="series" data-value="High Bay">
                            High Bay
                        </button>
                        <button type="button" class="filter-btn px-3.5 py-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 shrink-0 transition-all font-medium" data-filter-type="series" data-value="Stadium">
                            Stadium
                        </button>
                        <button type="button" class="filter-btn px-3.5 py-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 shrink-0 transition-all font-medium" data-filter-type="series" data-value="Dhurandhar">
                            Dhurandhar
                        </button>
                        <button type="button" class="filter-btn px-3.5 py-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 shrink-0 transition-all font-medium" data-filter-type="series" data-value="Sudarshan">
                            Sudarshan
                        </button>
                        <button type="button" class="filter-btn px-3.5 py-2 rounded-xl bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 shrink-0 transition-all font-medium" data-filter-type="series" data-value="Neo">
                            Neo
                        </button>
                    </div>

                    <!-- Filter by Wattage Select -->
                    <div class="flex items-center gap-2 shrink-0 border-t md:border-t-0 pt-3 md:pt-0 border-gray-100">
                        <label for="wattage-filter" class="text-xs font-bold uppercase tracking-wider text-gray-400 font-subheading shrink-0">
                            Wattage:
                        </label>
                        <select id="wattage-filter" class="bg-gray-50 border border-gray-200 text-gray-700 text-xs font-medium rounded-xl px-3 py-2 focus:outline-none focus:border-brand-medium">
                            <option value="all">All Wattages</option>
                            <option value="24W">24W</option>
                            <option value="30W">30W</option>
                            <option value="36W">36W</option>
                            <option value="50W">50W</option>
                            <option value="72W">72W</option>
                            <option value="100W">100W</option>
                            <option value="120W">120W</option>
                            <option value="150W">150W</option>
                            <option value="180W">180W</option>
                            <option value="200W">200W</option>
                            <option value="240W">240W</option>
                            <option value="300W">300W</option>
                            <option value="400W">400W</option>
                            <option value="480W">480W</option>
                            <option value="720W">720W</option>
                            <option value="960W">960W</option>
                        </select>
                    </div>

                </div>
            </div>

            <!-- Product Family Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 gap-8" id="product-family-grid">

                <?php foreach ($families as $fIdx => $fam): ?>
                <?php
                $famRfqUrl = $base_rfq_url . '?' . http_build_query([
                    'product'  => $fam['name'],
                    'category' => 'Industrial Lighting Solutions'
                ]);
                $wattageAttr = implode(',', $fam['wattages']);
                ?>
                <div class="mfg-card bg-white rounded-3xl border border-gray-200/80 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between overflow-hidden group reveal-fade-up"
                     data-series="<?= e($fam['series']) ?>"
                     data-wattages="<?= e($wattageAttr) ?>">

                    <!-- Top Card Image Container -->
                    <div class="p-6 bg-slate-50/60 border-b border-gray-100 flex items-center justify-center h-64 relative overflow-hidden">
                        <img src="<?= e($fam['image']) ?>"
                             alt="Merchant Brothers <?= e($fam['name']) ?>"
                             loading="lazy"
                             width="380"
                             height="260"
                             class="max-h-52 w-auto object-contain group-hover:scale-105 transition-transform duration-500">
                        <div class="absolute top-4 right-4 bg-brand-dark/85 text-brand-yellow text-[11px] font-bold px-3 py-1 rounded-full backdrop-blur-sm">
                            <?= e($fam['models_cnt']) ?> Models
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-6 flex-1 flex flex-col justify-between space-y-4">
                        <div>
                            <span class="text-[11px] font-bold text-brand-medium uppercase tracking-wider font-subheading block mb-1">
                                Series: <?= e($fam['series']) ?>
                            </span>
                            <h3 class="text-xl font-heading font-bold text-brand-dark mb-2">
                                <?= e($fam['name']) ?>
                            </h3>
                            <p class="text-gray-500 text-xs font-manrope leading-relaxed mb-4">
                                <?= e($fam['desc']) ?>
                            </p>

                            <!-- Wattage Summary Pill -->
                            <div class="bg-gray-50 border border-gray-200/80 px-3.5 py-2 rounded-xl text-xs font-bold text-brand-dark font-subheading flex items-center gap-2">
                                <i class="fa-solid fa-bolt text-brand-yellow text-xs"></i>
                                <span><?= e($fam['summary']) ?></span>
                            </div>
                        </div>

                        <!-- Card Action Controls -->
                        <div class="pt-3 border-t border-gray-100 space-y-2">
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button"
                                        class="toggle-variants-btn w-full py-2.5 px-3 rounded-xl bg-gray-100 hover:bg-gray-200 text-brand-dark font-btn font-bold text-xs flex items-center justify-center gap-1.5 transition-colors"
                                        data-target="variants-<?= e($fam['id']) ?>">
                                    <span>View Models</span>
                                    <i class="fa-solid fa-chevron-down text-[10px] transition-transform duration-300"></i>
                                </button>
                                <a href="<?= e($famRfqUrl) ?>"
                                   class="w-full py-2.5 px-3 rounded-xl bg-brand-yellow hover:bg-brand-dark hover:text-white text-brand-dark font-btn font-bold text-xs flex items-center justify-center gap-1.5 transition-colors text-center">
                                    <span>Request Quote</span>
                                    <i class="fa-solid fa-paper-plane text-[10px]"></i>
                                </a>
                            </div>

                            <!-- Expandable Models Panel -->
                            <div id="variants-<?= e($fam['id']) ?>" class="hidden pt-3 border-t border-dashed border-gray-200 space-y-2">
                                <h4 class="text-[11px] font-bold uppercase tracking-wider text-gray-400 font-subheading">Available Wattage Variants:</h4>
                                <div class="grid grid-cols-1 gap-1.5">
                                    <?php foreach ($fam['wattages'] as $wat): ?>
                                    <?php
                                    $vRfq = $base_rfq_url . '?' . http_build_query([
                                        'product'  => $fam['name'] . ' (' . $wat . ')',
                                        'category' => 'Industrial Lighting Solutions'
                                    ]);
                                    ?>
                                    <div class="flex items-center justify-between p-2 rounded-lg bg-gray-50 hover:bg-gray-100 text-xs border border-gray-100 transition-colors">
                                        <div class="flex items-center gap-2">
                                            <i class="fa-solid fa-circle-small text-[8px] text-brand-medium"></i>
                                            <span class="font-bold text-brand-dark font-subheading"><?= e($wat) ?></span>
                                            <span class="text-[10px] text-gray-400 font-manrope"><?= e($fam['name']) ?></span>
                                        </div>
                                        <a href="<?= e($vRfq) ?>" class="text-[11px] font-bold text-brand-medium hover:text-brand-dark transition-colors">
                                            Quote <i class="fa-solid fa-arrow-right text-[9px]"></i>
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
                <?php endforeach; ?>

            </div>

            <!-- No Results Fallback -->
            <div id="no-filter-results" class="hidden text-center py-16 bg-white rounded-3xl border border-gray-200/80 max-w-xl mx-auto my-8">
                <i class="fa-solid fa-lightbulb-slash text-4xl text-gray-300 mb-3"></i>
                <h3 class="text-lg font-bold font-heading text-brand-dark mb-1">No matching lighting series found</h3>
                <p class="text-xs text-gray-500 font-manrope mb-4">Try clearing your wattage or series filter options.</p>
                <button type="button" id="reset-filters-btn" class="px-5 py-2.5 rounded-full bg-brand-dark text-white text-xs font-bold font-btn hover:bg-brand-medium transition-colors">
                    Reset All Filters
                </button>
            </div>

        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         WHY CHOOSE OUR MANUFACTURING
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-white font-sans">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-14 reveal-fade-up">
                <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                    Core Advantages
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-3">
                    WHY CHOOSE OUR MANUFACTURING
                </h2>
                <p class="text-gray-500 font-manrope text-base">
                    Built to heavy-duty industrial specifications with comprehensive product range versatility.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-6">

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up stagger-1 text-center">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-layer-group text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-base mb-2">Multiple Lighting Series</h3>
                    <p class="text-gray-500 text-xs font-manrope leading-relaxed">
                        Comprehensive product families spanning slim flood lights, street lights, high bays, and high-mast stadium lights.
                    </p>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up stagger-2 text-center">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-bolt text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-base mb-2">Multiple Wattage Options</h3>
                    <p class="text-gray-500 text-xs font-manrope leading-relaxed">
                        Versatile wattage offerings from 24W up to 960W high-mast configurations for exact illumination demands.
                    </p>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up stagger-3 text-center">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-industry text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-base mb-2">Industrial Applications</h3>
                    <p class="text-gray-500 text-xs font-manrope leading-relaxed">
                        Constructed for rugged deployment across manufacturing plants, logistics warehouses, and commercial yards.
                    </p>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up stagger-4 text-center">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-sliders text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-base mb-2">Custom Requirements</h3>
                    <p class="text-gray-500 text-xs font-manrope leading-relaxed">
                        Flexible mounting, optic lens, and housing configurations customized to project requirements.
                    </p>
                </div>

                <div class="bg-gray-50 p-6 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up stagger-5 text-center">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-headset text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-base mb-2">Direct Support</h3>
                    <p class="text-gray-500 text-xs font-manrope leading-relaxed">
                        Direct technical engineering assistance from specification review to procurement and dispatch.
                    </p>
                </div>

            </div>
        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         MANUFACTURING CTA & CATALOG DOWNLOAD
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-gray-50 border-t border-gray-200/60 font-sans">
        <div class="container mx-auto px-6">
            <div class="bg-gradient-to-r from-brand-dark via-brand-dark to-brand-medium rounded-3xl p-10 lg:p-14 relative overflow-hidden flex flex-col lg:flex-row items-center justify-between text-white shadow-2xl">
                <div class="z-10 text-center lg:text-left mb-8 lg:mb-0 max-w-2xl">
                    <span class="inline-block px-3 py-1 rounded-full bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-3">
                        Direct B2B Manufacturing Supply
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-heading font-extrabold mb-4">Need Industrial Lighting Solutions?</h2>
                    <p class="text-base sm:text-lg text-brand-light/90 font-subheading font-medium">
                        Tell us your requirement and our team will connect with you.
                    </p>
                </div>
                <div class="z-10 shrink-0 flex flex-col sm:flex-row items-center gap-4">
                    <a href="<?= e($base_rfq_url . '?product=' . urlencode('Industrial Lighting Manufacturing')) ?>"
                       class="btn-primary bg-brand-yellow text-brand-dark px-9 py-4 rounded-full font-btn font-bold text-base hover:bg-white transition-all shadow-glow inline-flex items-center gap-2.5 w-full sm:w-auto justify-center">
                        <span>Request a Quote</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>

                    <?php if (file_exists(__DIR__ . '/assets/docs/merchantbrothers_Housing.pdf')): ?>
                    <a href="assets/docs/merchantbrothers_Housing.pdf"
                       download="Merchant-Brothers-Lighting-Catalog.pdf"
                       target="_blank"
                       class="inline-flex items-center gap-2 bg-white/10 hover:bg-white/20 text-white border border-white/20 px-7 py-4 rounded-full font-btn font-bold text-sm transition-all w-full sm:w-auto justify-center">
                        <i class="fa-solid fa-file-pdf text-brand-yellow text-sm"></i>
                        <span>Download Lighting Catalog</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

<!-- Filter & Expand JS Script -->
<script>
document.addEventListener('DOMContentLoaded', function(){
    
    // Toggle Models / Variants Expandable Accordion
    document.querySelectorAll('.toggle-variants-btn').forEach(function(btn){
        btn.addEventListener('click', function(e){
            e.preventDefault();
            var targetId = btn.getAttribute('data-target');
            var panel = document.getElementById(targetId);
            var icon = btn.querySelector('.fa-chevron-down');
            if(panel){
                var isHidden = panel.classList.toggle('hidden');
                if(icon){
                    icon.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(180deg)';
                }
                var btnSpan = btn.querySelector('span');
                if(btnSpan){
                    btnSpan.textContent = isHidden ? 'View Models' : 'Hide Models';
                }
            }
        });
    });

    // Filtering Logic
    var currentSeries = 'all';
    var currentWattage = 'all';
    var cards = document.querySelectorAll('.mfg-card');
    var noResults = document.getElementById('no-filter-results');

    function applyFilters() {
        var visibleCount = 0;
        cards.forEach(function(card){
            var cSeries = card.getAttribute('data-series') || '';
            var cWattages = (card.getAttribute('data-wattages') || '').split(',');

            var seriesMatch = (currentSeries === 'all' || cSeries === currentSeries);
            var wattageMatch = (currentWattage === 'all' || cWattages.includes(currentWattage));

            if (seriesMatch && wattageMatch) {
                card.classList.remove('hidden');
                visibleCount++;
            } else {
                card.classList.add('hidden');
            }
        });

        if (noResults) {
            noResults.classList.toggle('hidden', visibleCount > 0);
        }
    }

    // Series Button Filter Click
    document.querySelectorAll('.filter-btn').forEach(function(fBtn){
        fBtn.addEventListener('click', function(){
            document.querySelectorAll('.filter-btn').forEach(function(b){
                b.classList.remove('active-filter', 'font-semibold');
                b.classList.add('bg-gray-50', 'text-gray-700', 'font-medium');
            });
            fBtn.classList.add('active-filter', 'font-semibold');
            fBtn.classList.remove('bg-gray-50', 'text-gray-700', 'font-medium');
            currentSeries = fBtn.getAttribute('data-value') || 'all';
            applyFilters();
        });
    });

    // Wattage Select Filter Change
    var wattSelect = document.getElementById('wattage-filter');
    if (wattSelect) {
        wattSelect.addEventListener('change', function(){
            currentWattage = wattSelect.value;
            applyFilters();
        });
    }

    // Reset Filters Button
    var resetBtn = document.getElementById('reset-filters-btn');
    if (resetBtn) {
        resetBtn.addEventListener('click', function(){
            currentSeries = 'all';
            currentWattage = 'all';
            if (wattSelect) wattSelect.value = 'all';
            document.querySelectorAll('.filter-btn').forEach(function(b){
                b.classList.remove('active-filter', 'font-semibold');
                b.classList.add('bg-gray-50', 'text-gray-700', 'font-medium');
            });
            var allSeriesBtn = document.querySelector('.filter-btn[data-value="all"]');
            if (allSeriesBtn) {
                allSeriesBtn.classList.add('active-filter', 'font-semibold');
                allSeriesBtn.classList.remove('bg-gray-50', 'text-gray-700', 'font-medium');
            }
            applyFilters();
        });
    }

});
</script>

<style>
.filter-btn.active-filter {
    background-color: #1a2530 !important;
    color: #ffffff !important;
    border-color: #1a2530 !important;
}
.scrollbar-none::-webkit-scrollbar {
    display: none;
}
.scrollbar-none {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>

<?php require_once __DIR__ . '/components/footer.php'; ?>
