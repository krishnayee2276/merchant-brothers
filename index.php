<?php
$current_page = 'index';
$page_title   = 'Merchant Brothers – Authorized Industrial Automation & Machinery Components';
$page_desc    = 'Authorized B2B stockist and distributor of premier industrial automation PLCs, electrical drives, pneumatics, and heavy engineering machinery components in Mehsana, India.';
$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php']
];
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pdo_home = getPDO();
// Fetch categories with active product count
$home_categories = $pdo_home->query("
    SELECT c.id, c.name, c.slug, c.description, COUNT(p.id) AS total_products 
    FROM categories c 
    LEFT JOIN products p ON p.category_id = c.id AND p.status = 'active' 
    WHERE c.status = 'active' 
    GROUP BY c.id 
    ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll();

$heroPoster = __DIR__ . '/assets/images/hero.jpg';
if (!file_exists($heroPoster)) {
    $srcImg = 'C:/Users/DELL/.gemini/antigravity/brain/3f89fb0d-d1d8-4259-a4d2-d5bceaa2213b/hero_poster_1786685959650.png';
    if (file_exists($srcImg)) {
        @copy($srcImg, $heroPoster);
    }
}

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

    <!-- ═══════════════════════════════════════════════
         HERO SECTION – Full-height Video Overlay
         ═══════════════════════════════════════════════ -->
    <section id="hero" class="video-container relative flex items-center justify-center min-h-[90vh] lg:min-h-screen overflow-hidden">
        <video autoplay muted loop playsinline preload="auto"
               poster="assets/images/hero.jpg"
               class="absolute inset-0 w-full h-full object-cover scale-105 transition-transform duration-1000 z-0">
            <source src="assets/videos/hero.mp4" type="video/mp4">
            <source src="/merchant-brothers/assets/videos/hero.mp4" type="video/mp4">
            <source src="https://raw.githubusercontent.com/krishnayee2276/merchant-brothers/main/assets/videos/hero.mp4" type="video/mp4">
            <img src="assets/images/hero.jpg" alt="Merchant Brothers Industrial Manufacturing" class="w-full h-full object-cover">
        </video>

        <!-- Gradient Overlay with Radial Contrast for Video Readability -->
        <div class="overlay absolute inset-0 flex items-center justify-center z-10" style="background: radial-gradient(circle at center, rgba(22, 74, 65, 0.65) 0%, rgba(10, 35, 30, 0.75) 100%);">
            <div class="container mx-auto px-5 sm:px-6 text-center text-white pt-28 sm:pt-36 lg:pt-44 pb-12 sm:pb-16">

                <!-- Badge -->
                <div class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-1.5 sm:py-2 rounded-full bg-white/10 border border-white/20 text-brand-yellow text-[11px] sm:text-xs font-subheading uppercase tracking-widest mb-6 backdrop-blur-md max-w-full">
                    <span class="w-2 h-2 rounded-full bg-brand-yellow animate-ping shrink-0"></span>
                    <span class="truncate">High-Spec Industrial Supply &amp; B2B Procurement</span>
                </div>

                <!-- Hero Heading (Sora 700, 50-54px desktop, 40-46px tablet, 30-36px mobile, max-w 920px, line-height 1.08, tracking -0.02em) -->
                <h1 class="font-sora font-bold text-center tracking-[-0.02em] max-w-[920px] mx-auto text-[26px] sm:text-[38px] md:text-[52px] leading-[1.12] sm:leading-[1.08] mb-6">
                    <span class="text-white block mb-2 sm:mb-3">One Trusted Source for</span>
                    <span class="text-brand-yellow font-sora font-bold text-[24px] sm:text-[34px] md:text-[46px] leading-[1.12] sm:leading-[1.08] block">
                        Industrial Automation,<br class="hidden sm:inline">
                        Electrical &amp; Mechanical<br class="hidden sm:inline">
                        Components
                    </span>
                </h1>

                <!-- Hero Description (Manrope 400-500, 17.5px desktop, max-w 740px, line-height 1.5) -->
                <p class="text-[14px] sm:text-[16.5px] md:text-[17.5px] max-w-[740px] mx-auto text-white/90 font-manrope font-normal leading-[1.5] mb-8 sm:mb-9 text-center">
                    Trusted B2B distributor of automation, electrical, and pneumatic machinery components for global enterprises.
                </p>

                <!-- Buttons -->
                <div class="flex flex-col sm:flex-row justify-center items-center gap-3.5 sm:gap-6 w-full max-w-md mx-auto sm:max-w-none">
                    <a href="#categories"
                       class="btn-primary w-full sm:w-auto bg-brand-yellow text-brand-dark px-7 sm:px-9 py-3.5 sm:py-4 rounded-full font-btn font-bold text-sm sm:text-base hover:bg-white transition-all shadow-glow flex items-center justify-center gap-3">
                        <span>Explore Categories</span>
                        <i class="fa-solid fa-arrow-down text-xs"></i>
                    </a>
                    <a href="/merchant-brothers/inquiry.php"
                       class="w-full sm:w-auto border-2 border-white/80 text-white px-7 sm:px-9 py-3.5 sm:py-4 rounded-full font-btn font-bold text-sm sm:text-base hover:bg-white hover:text-brand-dark hover:border-white transition-all backdrop-blur-sm flex items-center justify-center gap-3">
                        <span>Request a Quote (RFQ)</span>
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                    </a>
                </div>

                <!-- Animated Scroll Indicator -->
                <div class="mt-16 hidden lg:flex flex-col items-center justify-center opacity-80 hover:opacity-100 transition-opacity">
                    <a href="#brands" class="flex flex-col items-center text-xs font-subheading uppercase tracking-widest text-brand-light/70">
                        <span>Scroll to Explore</span>
                        <div class="w-6 h-10 border-2 border-white/40 rounded-full flex items-start justify-center p-1.5 mt-2">
                            <div class="w-1.5 h-3 bg-brand-yellow rounded-full animate-bounce"></div>
                        </div>
                    </a>
                </div>

            </div>
        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         TRUSTED GLOBAL BRANDS TICKER (INFINITE MARQUEE)
         ═══════════════════════════════════════════════ -->
    <section id="brands" class="py-16 bg-slate-50 border-b border-gray-200/70 overflow-hidden relative">
        <div class="container mx-auto px-6 mb-8 text-center reveal-fade-up">
            <span class="inline-block px-3.5 py-1 rounded-full bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                Global OEM Strategic Supply
            </span>
            <h2 class="text-3xl sm:text-4xl font-heading font-bold text-brand-dark">Trusted Global Brands</h2>
            <p class="text-gray-500 text-sm font-manrope mt-2 max-w-xl mx-auto">
                Authorized B2B stockist &amp; distributor for premier global industrial automation and engineering OEMs.
            </p>
        </div>

        <div class="brand-marquee-container py-4 bg-white border-y border-gray-200/60 shadow-inner">
            <div class="brand-marquee-track">
                <!-- Track 1 -->
                <div class="flex items-center gap-6 pr-6 shrink-0">
                    <span class="brand-badge"><i class="fa-solid fa-microchip text-brand-dark text-base"></i> SIEMENS</span>
                    <span class="brand-badge"><i class="fa-solid fa-bolt text-brand-dark text-base"></i> SCHNEIDER ELECTRIC</span>
                    <span class="brand-badge"><i class="fa-solid fa-robot text-brand-dark text-base"></i> OMRON</span>
                    <span class="brand-badge"><i class="fa-solid fa-industry text-brand-dark text-base"></i> ABB</span>
                    <span class="brand-badge"><i class="fa-solid fa-wind text-brand-dark text-base"></i> FESTO</span>
                    <span class="brand-badge"><i class="fa-solid fa-gears text-brand-dark text-base"></i> MITSUBISHI ELECTRIC</span>
                    <span class="brand-badge"><i class="fa-solid fa-wave-square text-brand-dark text-base"></i> DANFOSS</span>
                    <span class="brand-badge"><i class="fa-solid fa-server text-brand-dark text-base"></i> ALLEN-BRADLEY</span>
                </div>
                <!-- Track 2 (Exact Replica for 100% Seamless Loop) -->
                <div class="flex items-center gap-6 pr-6 shrink-0">
                    <span class="brand-badge"><i class="fa-solid fa-microchip text-brand-dark text-base"></i> SIEMENS</span>
                    <span class="brand-badge"><i class="fa-solid fa-bolt text-brand-dark text-base"></i> SCHNEIDER ELECTRIC</span>
                    <span class="brand-badge"><i class="fa-solid fa-robot text-brand-dark text-base"></i> OMRON</span>
                    <span class="brand-badge"><i class="fa-solid fa-industry text-brand-dark text-base"></i> ABB</span>
                    <span class="brand-badge"><i class="fa-solid fa-wind text-brand-dark text-base"></i> FESTO</span>
                    <span class="brand-badge"><i class="fa-solid fa-gears text-brand-dark text-base"></i> MITSUBISHI ELECTRIC</span>
                    <span class="brand-badge"><i class="fa-solid fa-wave-square text-brand-dark text-base"></i> DANFOSS</span>
                    <span class="brand-badge"><i class="fa-solid fa-server text-brand-dark text-base"></i> ALLEN-BRADLEY</span>
                </div>
            </div>
        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         COMPANY OVERVIEW & ANIMATED COUNTERS
         ═══════════════════════════════════════════════ -->
    <section id="about" class="py-24 bg-white">
        <div class="container mx-auto px-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-16 items-center">

                <div class="reveal-fade-up">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-4">
                        <i class="fa-solid fa-building"></i> About Merchant Brothers
                    </div>
                    <h2 class="text-3xl sm:text-4xl lg:text-5xl font-heading font-bold text-brand-dark mb-6 leading-tight">
                        Engineering Excellence for Heavy Industry &amp; Manufacturing
                    </h2>
                    <p class="text-gray-600 mb-6 leading-relaxed font-manrope text-base">
                        With over two decades of technical expertise, Merchant Brothers is a premier distributor of high-spec industrial machinery components. We partner with leading global OEMs to supply reliable, factory-sealed components to manufacturing plants, energy facilities, and automation contractors.
                    </p>

                    <?php if (doc_exists('company-profile-domestic.pdf')): ?>
                    <div class="mb-6">
                        <a href="/merchant-brothers/assets/docs/company-profile-domestic.pdf"
                           download="Merchant-Brothers-Company-Profile.pdf"
                           target="_blank"
                           class="inline-flex items-center gap-2.5 bg-brand-dark text-white px-6 py-3 rounded-full font-bold text-sm hover:bg-brand-medium transition-all shadow-md">
                            <i class="fa-solid fa-file-pdf text-brand-yellow text-base"></i>
                            <span>Download Company Profile</span>
                        </a>
                    </div>
                    <?php endif; ?>

                    <!-- Animated Counters Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 border-t border-gray-100 pt-8 mt-8">
                        <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100 stat-card">
                            <span class="text-3xl font-extrabold text-brand-dark font-heading block">15+</span>
                            <p class="text-xs text-gray-500 font-subheading mt-1">Years Experience</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100 stat-card">
                            <span class="text-3xl font-extrabold text-brand-dark font-heading block">50k+</span>
                            <p class="text-xs text-gray-500 font-subheading mt-1">Parts Delivered</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100 stat-card">
                            <span class="text-3xl font-extrabold text-brand-dark font-heading block">500+</span>
                            <p class="text-xs text-gray-500 font-subheading mt-1">B2B Clients</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-gray-50 border border-gray-100 stat-card">
                            <span class="text-3xl font-extrabold text-brand-dark font-heading block">99.8%</span>
                            <p class="text-xs text-gray-500 font-subheading mt-1">On-Time Dispatch</p>
                        </div>
                    </div>
                </div>

                <div class="relative reveal-fade-up stagger-2">
                    <div class="relative overflow-hidden rounded-3xl shadow-2xl group border border-gray-100">
                        <img class="w-full object-cover h-[480px] group-hover:scale-105 transition-transform duration-700"
                             src="https://images.unsplash.com/photo-1581092160607-ee22621dd758?auto=format&fit=crop&q=80"
                             alt="Engineer inspecting industrial hardware components">
                        <div class="absolute inset-0 bg-gradient-to-t from-brand-dark/70 via-transparent to-transparent"></div>
                    </div>
                </div>

            </div>
        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         WHY CHOOSE MERCHANT BROTHERS
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-gray-50 border-y border-gray-200/60">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-16 reveal-fade-up">
                <span class="inline-block px-3 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3">
                    Corporate Strengths
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-bold text-brand-dark mb-4">
                    Why Industry Leaders Partner With Us
                </h2>
                <p class="text-gray-500 font-manrope text-base">
                    Uncompromising component standards, rapid logistics, and technical engineering support.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">

                <div class="bg-white p-8 rounded-3xl border border-gray-200/70 shadow-sm hover:shadow-xl transition-all duration-300 reveal-fade-up stagger-1">
                    <div class="w-14 h-14 bg-brand-dark/10 rounded-2xl flex items-center justify-center text-brand-dark mb-6">
                        <i class="fa-solid fa-certificate text-2xl text-brand-dark"></i>
                    </div>
                    <h3 class="text-xl font-heading font-bold text-brand-dark mb-3">100% Genuine OEM Supply</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Every part is sourced directly from authorized global manufacturers with full documentation and factory warranty.
                    </p>
                </div>

                <div class="bg-white p-8 rounded-3xl border border-gray-200/70 shadow-sm hover:shadow-xl transition-all duration-300 reveal-fade-up stagger-2">
                    <div class="w-14 h-14 bg-brand-medium/10 rounded-2xl flex items-center justify-center text-brand-medium mb-6">
                        <i class="fa-solid fa-truck-fast text-2xl text-brand-medium"></i>
                    </div>
                    <h3 class="text-xl font-heading font-bold text-brand-dark mb-3">Rapid Logistics Dispatch</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Optimized warehouse inventory and priority logistics to eliminate factory downtime during emergency repairs.
                    </p>
                </div>

                <div class="bg-white p-8 rounded-3xl border border-gray-200/70 shadow-sm hover:shadow-xl transition-all duration-300 reveal-fade-up stagger-3">
                    <div class="w-14 h-14 bg-brand-yellow/15 rounded-2xl flex items-center justify-center text-brand-dark mb-6">
                        <i class="fa-solid fa-user-gear text-2xl text-brand-dark"></i>
                    </div>
                    <h3 class="text-xl font-heading font-bold text-brand-dark mb-3">Dedicated Technical Assistance</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        In-house sales engineers review your technical drawings and specs to ensure 100% model compatibility.
                    </p>
                </div>

            </div>
        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         PRODUCT CATEGORIES (CLEAN CLICKABLE CARDS)
         ═══════════════════════════════════════════════ -->
    <section id="categories" class="py-24 bg-brand-dark text-white overflow-hidden relative">
        <div class="absolute top-0 right-0 w-96 h-96 bg-brand-medium/20 rounded-full filter blur-3xl pointer-events-none"></div>

        <div class="container mx-auto px-6 relative z-10">
            <div class="text-center mb-16 reveal-fade-up">
                <span class="inline-block px-3 py-1.5 rounded-lg bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-4">
                    Product Specializations
                </span>
                <h2 class="text-4xl md:text-5xl font-heading font-bold mb-4">Explore Industrial Categories</h2>
                <p class="text-brand-light/70 max-w-2xl mx-auto font-subheading text-base">Select any category to browse detailed specifications and submit instant RFQ requests.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php
                $catIcons = [
                    'automation' => 'fa-robot',
                    'electrical' => 'fa-bolt',
                    'mechanical' => 'fa-gears',
                    'pneumatics' => 'fa-wind',
                    'consumable' => 'fa-oil-can',
                    'general'    => 'fa-boxes-stacked'
                ];
                foreach ($home_categories as $hIndex => $hCat):
                    $iconClass = $catIcons[strtolower($hCat['slug'])] ?? 'fa-box-archive';
                    $catUrl    = '/merchant-brothers/products.php?cat=' . urlencode($hCat['slug']);
                ?>
                <a href="<?= $catUrl ?>"
                   class="category-card block group rounded-3xl p-8 border border-white/10 hover:border-brand-yellow transition-all duration-300 reveal-fade-up stagger-<?= ($hIndex % 3) + 1 ?>">
                    
                    <!-- Icon -->
                    <div class="w-16 h-16 bg-brand-yellow rounded-2xl flex items-center justify-center mb-6 text-brand-dark group-hover:scale-110 group-hover:rotate-3 transition-transform shadow-lg">
                        <i class="fa-solid <?= $iconClass ?> text-3xl"></i>
                    </div>

                    <!-- Category Name -->
                    <h3 class="text-2xl font-heading font-bold mb-3 text-white group-hover:text-brand-yellow transition-colors">
                        <?= e($hCat['name']) ?>
                    </h3>

                    <!-- Short Description -->
                    <p class="text-brand-light/80 text-sm leading-relaxed mb-6 font-manrope">
                        <?= e($hCat['description'] ?: 'High precision components engineered for demanding industrial operations.') ?>
                    </p>

                    <!-- Total Products Count & Explore CTA -->
                    <div class="flex items-center justify-between pt-5 border-t border-white/10 text-xs font-btn font-bold uppercase tracking-wider text-brand-yellow">
                        <span class="text-brand-light/60 font-subheading">
                            <?= (int)$hCat['total_products'] ?> Products
                        </span>
                        <span class="flex items-center gap-2 group-hover:translate-x-1 transition-transform">
                            Explore Products <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </span>
                    </div>

                </a>
                <?php endforeach; ?>
            </div>

            <div class="mt-16 text-center reveal-fade-up">
                <a href="/merchant-brothers/products.php"
                   class="btn-primary inline-flex items-center gap-3 bg-white text-brand-dark px-10 py-4 rounded-full font-btn font-bold hover:bg-brand-yellow transition-all shadow-xl">
                    <span>Explore Complete Catalog</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>

        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         WE ARE DEALING WITH (PART 2)
         ═══════════════════════════════════════════════ -->
    <section id="we-are-dealing-with" class="py-24 bg-gray-50 border-t border-gray-200/60">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-16 reveal-fade-up">
                <span class="inline-block px-3 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                    Business Sectors
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-4 uppercase tracking-tight">
                    We Are Dealing With
                </h2>
                <p class="text-gray-500 font-manrope text-base">
                    Supplying specialized industrial materials, machinery spares, and precision components across major manufacturing and production fields.
                </p>
            </div>

            <?php
            $indIcons = [
                'Agriculture' => 'fa-wheat-awn',
                'Automobile' => 'fa-car-side',
                'Sanitaryware' => 'fa-faucet-drip',
                'Glass Manufacturing' => 'fa-flask-vial',
                'Chemical Industry' => 'fa-vial-circle-check',
                'Rubber Spare Manufacturer' => 'fa-gear',
                'Packaging Material' => 'fa-boxes-packing'
            ];
            $indList = $pdo_home->query("SELECT * FROM industries WHERE status='active' ORDER BY sort_order ASC, name ASC")->fetchAll(PDO::FETCH_ASSOC);
            $row1 = array_slice($indList, 0, 4);
            $row2 = array_slice($indList, 4, 3);
            ?>

            <div class="max-w-6xl mx-auto space-y-6">
                <!-- Row 1: 4 Cards on Desktop -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php foreach ($row1 as $idx => $ind): ?>
                    <?php $iIcon = $indIcons[$ind['name']] ?? 'fa-industry'; ?>
                    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-xl hover:border-brand-medium/40 transition-all duration-300 group flex flex-col justify-between reveal-fade-up stagger-<?= $idx + 1 ?>">
                        <div>
                            <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-4 group-hover:bg-brand-yellow group-hover:text-brand-dark transition-colors">
                                <i class="fa-solid <?= $iIcon ?> text-xl"></i>
                            </div>
                            <h3 class="font-heading font-bold text-lg text-brand-dark mb-2 group-hover:text-brand-medium transition-colors">
                                <?= e($ind['name']) ?>
                            </h3>
                            <p class="text-gray-500 text-xs font-manrope leading-relaxed">
                                <?= e($ind['description']) ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Row 2: 3 Cards Centered on Desktop -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 lg:max-w-4xl lg:mx-auto">
                    <?php foreach ($row2 as $idx => $ind): ?>
                    <?php $iIcon = $indIcons[$ind['name']] ?? 'fa-industry'; ?>
                    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-xl hover:border-brand-medium/40 transition-all duration-300 group flex flex-col justify-between reveal-fade-up stagger-<?= $idx + 1 ?>">
                        <div>
                            <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-4 group-hover:bg-brand-yellow group-hover:text-brand-dark transition-colors">
                                <i class="fa-solid <?= $iIcon ?> text-xl"></i>
                            </div>
                            <h3 class="font-heading font-bold text-lg text-brand-dark mb-2 group-hover:text-brand-medium transition-colors">
                                <?= e($ind['name']) ?>
                            </h3>
                            <p class="text-gray-500 text-xs font-manrope leading-relaxed">
                                <?= e($ind['description']) ?>
                            </p>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         MANUFACTURING CAPABILITIES
         ═══════════════════════════════════════════════ -->
    <section id="manufacturing-capabilities" class="py-20 bg-white border-t border-gray-200/60">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-12 reveal-fade-up">
                <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                    MANUFACTURING CAPABILITIES
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-3">
                    In-House Industrial Manufacturing
                </h2>
                <p class="text-gray-600 font-manrope text-base max-w-2xl mx-auto">
                    Merchant Brothers manufactures industrial lighting solutions, anti-vibration rubber pads, and industrial packaging bags for demanding industrial and commercial applications.
                </p>
            </div>

            <!-- 3-Column Manufacturing Capability Cards -->
            <div class="max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-7 items-stretch">
                <!-- Card 1: Industrial Lighting Manufacturing -->
                <div class="bg-gray-50 rounded-3xl border border-gray-200/80 p-5 sm:p-6 shadow-sm hover:shadow-md transition-all reveal-fade-up flex flex-col">
                    <div class="relative rounded-2xl overflow-hidden shadow-md border border-gray-200/60 h-52 sm:h-56 bg-white flex items-center justify-center p-4 shrink-0">
                        <img src="assets/images/manufacturing/premium-slim-flood-light.webp"
                             alt="Merchant Brothers Industrial Flood Lights Manufacturing"
                             loading="lazy"
                             width="400"
                             height="300"
                             class="w-full h-full object-contain hover:scale-105 transition-transform duration-500"
                             onerror="this.src='/merchant-brothers/assets/images/manufacturing/premium-slim-flood-light.webp'">
                        <div class="absolute top-3.5 left-3.5 bg-brand-dark/90 text-brand-yellow text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full backdrop-blur-sm">
                            In-House Production
                        </div>
                    </div>
                    <div class="pt-5 flex-1 flex flex-col justify-between space-y-5">
                        <div class="space-y-3.5">
                            <div class="space-y-1">
                                <span class="text-xs font-bold text-brand-medium uppercase tracking-wider font-subheading">In-House Manufacturing</span>
                                <h3 class="text-xl font-heading font-bold text-brand-dark leading-snug">Industrial Lighting Manufacturing</h3>
                                <p class="text-xs font-semibold text-brand-dark/70 font-subheading leading-relaxed">Multiple lighting series and wattage options available.</p>
                            </div>
                            <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                                Engineered for high performance and durability across demanding factory floors, commercial spaces, and outdoor infrastructure.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-700 font-subheading">
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Multiple Lighting Series</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Multiple Wattage Options</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Industrial Applications</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Custom Requirements</span>
                                </li>
                            </ul>
                        </div>
                        <div class="pt-1">
                            <a href="/merchant-brothers/manufacturing.php"
                               class="btn-primary inline-flex items-center justify-center gap-2.5 bg-brand-yellow text-brand-dark px-6 py-3 rounded-full font-btn font-bold text-sm hover:bg-brand-dark hover:text-white transition-all shadow-md w-full sm:w-auto">
                                <span>Explore Manufacturing</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Anti Vibration Rubber Pad Manufacturing -->
                <div class="bg-gray-50 rounded-3xl border border-gray-200/80 p-5 sm:p-6 shadow-sm hover:shadow-md transition-all reveal-fade-up flex flex-col">
                    <div class="relative rounded-2xl overflow-hidden shadow-md border border-gray-200/60 h-52 sm:h-56 bg-white flex items-center justify-center p-4 shrink-0">
                        <img src="/merchant-brothers/uploads/products/anti-vibration-rubber-mount-pad-300-300-25-mm.webp"
                             alt="Merchant Brothers Anti Vibration Rubber Pad Manufacturing"
                             loading="lazy"
                             width="400"
                             height="300"
                             class="w-full h-full object-contain hover:scale-105 transition-transform duration-500">
                        <div class="absolute top-3.5 left-3.5 bg-brand-dark/90 text-brand-yellow text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full backdrop-blur-sm">
                            In-House Production
                        </div>
                    </div>
                    <div class="pt-5 flex-1 flex flex-col justify-between space-y-5">
                        <div class="space-y-3.5">
                            <div class="space-y-1">
                                <span class="text-xs font-bold text-brand-medium uppercase tracking-wider font-subheading">IN-HOUSE MANUFACTURING</span>
                                <h3 class="text-xl font-heading font-bold text-brand-dark leading-snug">Anti Vibration Rubber Pad Manufacturing</h3>
                                <p class="text-xs font-semibold text-brand-dark/70 font-subheading leading-relaxed">Suitable for industrial machinery, equipment mounting, and vibration isolation applications.</p>
                            </div>
                            <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                                Merchant Brothers manufactures anti-vibration rubber pads designed to help reduce vibration transmission and absorb mechanical shock in industrial applications.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-700 font-subheading">
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Vibration Isolation Solutions</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Industrial Machinery Applications</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Shock Absorption</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Custom Requirements</span>
                                </li>
                            </ul>
                        </div>
                        <div class="pt-1">
                            <a href="/merchant-brothers/rubber-pad-manufacturing.php"
                               class="btn-primary inline-flex items-center justify-center gap-2.5 bg-brand-yellow text-brand-dark px-6 py-3 rounded-full font-btn font-bold text-sm hover:bg-brand-dark hover:text-white transition-all shadow-md w-full sm:w-auto">
                                <span>Explore Manufacturing</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Packaging Bag Manufacturing -->
                <div class="bg-gray-50 rounded-3xl border border-gray-200/80 p-5 sm:p-6 shadow-sm hover:shadow-md transition-all reveal-fade-up flex flex-col">
                    <div class="relative rounded-2xl overflow-hidden shadow-md border border-gray-200/60 h-52 sm:h-56 bg-white flex items-center justify-center p-4 shrink-0">
                        <img src="/merchant-brothers/assets/images/manufacturing/packaging-bag-manufacturing.jpg"
                             alt="Merchant Brothers Packaging Bag Manufacturing"
                             loading="lazy"
                             width="400"
                             height="300"
                             class="w-full h-full object-contain hover:scale-105 transition-transform duration-500">
                        <div class="absolute top-3.5 left-3.5 bg-brand-dark/90 text-brand-yellow text-[11px] font-bold uppercase tracking-wider px-3 py-1 rounded-full backdrop-blur-sm">
                            In-House Production
                        </div>
                    </div>
                    <div class="pt-5 flex-1 flex flex-col justify-between space-y-5">
                        <div class="space-y-3.5">
                            <div class="space-y-1">
                                <span class="text-xs font-bold text-brand-medium uppercase tracking-wider font-subheading">IN-HOUSE MANUFACTURING</span>
                                <h3 class="text-xl font-heading font-bold text-brand-dark leading-snug">Packaging Bag Manufacturing</h3>
                                <p class="text-xs font-semibold text-brand-dark/70 font-subheading leading-relaxed">Packaging solutions for industrial and commercial material handling requirements.</p>
                            </div>
                            <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                                Merchant Brothers provides industrial packaging bag manufacturing solutions designed for reliable and efficient material packaging.
                            </p>
                            <ul class="space-y-2 text-sm text-gray-700 font-subheading">
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Industrial Packaging Solutions</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Material Handling Applications</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Reliable Packaging</span>
                                </li>
                                <li class="flex items-center gap-2.5">
                                    <i class="fa-solid fa-circle-check text-brand-medium text-xs shrink-0"></i>
                                    <span>Custom Requirements</span>
                                </li>
                            </ul>
                        </div>
                        <div class="pt-1">
                            <a href="/merchant-brothers/packaging-bag-manufacturing.php"
                               class="btn-primary inline-flex items-center justify-center gap-2.5 bg-brand-yellow text-brand-dark px-6 py-3 rounded-full font-btn font-bold text-sm hover:bg-brand-dark hover:text-white transition-all shadow-md w-full sm:w-auto">
                                <span>Explore Manufacturing</span>
                                <i class="fa-solid fa-arrow-right text-xs"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>


    <!-- ═══════════════════════════════════════════════
         INQUIRY CALL TO ACTION
         ═══════════════════════════════════════════════ -->
    <section id="inquiry-cta" class="py-20 bg-gray-50">
        <div class="container mx-auto px-6">
            <div class="bg-gradient-to-r from-brand-dark via-brand-dark to-brand-medium rounded-3xl p-10 lg:p-14 relative overflow-hidden flex flex-col lg:flex-row items-center justify-between text-white shadow-2xl">
                <div class="z-10 text-center lg:text-left mb-8 lg:mb-0 max-w-2xl">
                    <span class="inline-block px-3 py-1 rounded-full bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-3">
                        Custom Quotations
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-heading font-bold mb-4">Require Specific Industrial Parts?</h2>
                    <p class="text-lg text-brand-light/90 font-subheading font-medium">Send us your technical specs, part numbers, or drawings. Our engineering team will deliver a competitive quotation fast.</p>
                </div>
                <div class="z-10 shrink-0">
                    <a href="/merchant-brothers/inquiry.php"
                       class="btn-primary bg-brand-yellow text-brand-dark px-10 py-5 rounded-full font-btn font-bold text-base hover:bg-white transition-all shadow-glow inline-flex items-center gap-3">
                        <span>Get a Quick RFQ Quote</span>
                        <i class="fa-solid fa-paper-plane text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/components/footer.php'; ?>
