<?php
/**
 * Merchant Brothers – Packaging Bag Manufacturing Page
 */
$page_title       = 'Packaging Bag Manufacturing | Merchant Brothers';
$page_desc        = 'Merchant Brothers provides industrial packaging bag manufacturing solutions designed for reliable and efficient material packaging across industrial and commercial applications.';
$meta_description = $page_desc;
$current_page     = 'manufacturing';

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/merchant-brothers/'],
    ['name' => 'Packaging Bag Manufacturing', 'url' => '/merchant-brothers/packaging-bag-manufacturing.php']
];

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';

$rfq_url = '/merchant-brothers/inquiry.php?product=' . urlencode('Packaging Bag Manufacturing');
$bag_img = '/merchant-brothers/assets/images/manufacturing/packaging-bag-manufacturing.jpg';
$clean_phone = preg_replace('/[^0-9]/', '', (string) SITE_PHONE);
?>

    <!-- ═══════════════════════════════════════════════
         HERO SECTION
         ═══════════════════════════════════════════════ -->
    <section class="pt-32 pb-16 bg-brand-dark text-white relative overflow-hidden font-sans">
        <div class="absolute inset-0 pointer-events-none">
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-brand-medium/20 rounded-full blur-3xl"></div>
            <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-brand-yellow/10 rounded-full blur-3xl"></div>
        </div>

        <div class="container mx-auto px-6 relative z-10">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="mb-6">
                <ol class="flex flex-wrap items-center gap-2 text-xs text-brand-light/70 font-subheading">
                    <li><a href="/merchant-brothers/" class="hover:text-brand-yellow transition-colors">Home</a></li>
                    <li><i class="fa-solid fa-chevron-right text-[10px] opacity-60"></i></li>
                    <li><span class="text-brand-light/85">Manufacturing</span></li>
                    <li><i class="fa-solid fa-chevron-right text-[10px] opacity-60"></i></li>
                    <li class="text-brand-yellow font-semibold">Packaging Bag Manufacturing</li>
                </ol>
            </nav>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
                <!-- Hero Content -->
                <div class="lg:col-span-7 space-y-6">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-brand-yellow text-xs font-subheading uppercase tracking-widest font-semibold">
                        <i class="fa-solid fa-industry text-[11px]"></i>
                        <span>In-House Manufacturing</span>
                    </span>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-heading font-extrabold leading-tight">
                        Packaging Bag Manufacturing
                    </h1>

                    <p class="text-base sm:text-lg text-gray-200 font-manrope leading-relaxed max-w-2xl">
                        Merchant Brothers provides industrial packaging bag manufacturing solutions designed for reliable and efficient material packaging.
                    </p>

                    <p class="text-sm text-brand-light/90 font-subheading font-medium">
                        Packaging solutions for industrial and commercial material handling requirements.
                    </p>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4 pt-2">
                        <a href="<?= e($rfq_url) ?>"
                           class="btn-primary bg-brand-yellow text-brand-dark px-8 py-4 rounded-full font-btn font-bold text-sm sm:text-base hover:bg-white transition-all shadow-glow inline-flex items-center justify-center gap-2.5">
                            <span>Request Quote</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                        <a href="/merchant-brothers/contact.php"
                           class="inline-flex items-center justify-center gap-2.5 bg-white/10 hover:bg-white/20 text-white border border-white/20 px-7 py-4 rounded-full font-btn font-bold text-sm transition-all">
                            <i class="fa-solid fa-phone text-brand-yellow text-xs"></i>
                            <span>Contact Us</span>
                        </a>
                    </div>
                </div>

                <!-- Hero Image Showcase -->
                <div class="lg:col-span-5">
                    <div class="relative bg-white/10 backdrop-blur-md rounded-3xl p-4 sm:p-5 border border-white/15 shadow-2xl">
                        <div class="relative rounded-2xl overflow-hidden bg-white h-72 sm:h-80 lg:h-96 flex items-center justify-center p-6">
                            <img src="<?= e($bag_img) ?>"
                                 alt="Merchant Brothers Packaging Bag Manufacturing"
                                 width="500"
                                 height="375"
                                 class="w-full h-full object-contain hover:scale-105 transition-transform duration-500">
                            <div class="absolute top-4 left-4 bg-brand-dark/90 text-brand-yellow text-[11px] font-bold uppercase tracking-wider px-3.5 py-1.5 rounded-full shadow-sm">
                                In-House Production
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         ABOUT OUR MANUFACTURING
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-white font-sans">
        <div class="container mx-auto px-6">
            <div class="max-w-5xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-5 reveal-fade-up">
                    <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest font-semibold">
                        About Our Manufacturing
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark leading-tight">
                        Dependable Packaging Solutions for Industrial Material Handling
                    </h2>
                    <p class="text-gray-600 font-manrope text-base leading-relaxed">
                        At Merchant Brothers, our packaging bag manufacturing capability is centered on supporting industrial and commercial buyers with consistent, dependable packaging supply. We focus on practical packaging solutions built for organized filling, stacking, storage, and material dispatch.
                    </p>
                    <p class="text-gray-600 font-manrope text-base leading-relaxed">
                        From plant-floor material handling to bulk goods containment and warehousing workflows, our team collaborates directly with procurement and operations teams to address recurring supply needs and custom requirements.
                    </p>
                </div>

                <div class="lg:col-span-5 reveal-fade-up">
                    <div class="bg-gray-50 rounded-3xl border border-gray-200/80 p-7 space-y-5 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-brand-dark text-brand-yellow flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-box-open text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-heading font-bold text-brand-dark text-lg">Manufacturing Focus</h3>
                                <p class="text-xs text-gray-500 font-subheading">Direct Industrial B2B Supply</p>
                            </div>
                        </div>
                        <ul class="space-y-3 text-sm text-gray-700 font-subheading">
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-check text-brand-medium mt-1 text-xs"></i>
                                <span>Dedicated packaging capability for industrial and commercial use</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-check text-brand-medium mt-1 text-xs"></i>
                                <span>Designed for reliable and efficient material packaging workflows</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-check text-brand-medium mt-1 text-xs"></i>
                                <span>Suited for material handling, storage, and dispatch operations</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-check text-brand-medium mt-1 text-xs"></i>
                                <span>Direct consultation for recurring and custom requirement orders</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         INDUSTRIAL & COMMERCIAL APPLICATIONS
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-gray-50 border-t border-gray-200/60 font-sans">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-12 reveal-fade-up">
                <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                    Where It Works
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-3">
                    Industrial &amp; Commercial Applications
                </h2>
                <p class="text-gray-600 font-manrope text-base">
                    Packaging solutions suited for industrial operations, commercial material handling, and supply chain logistics.
                </p>
            </div>

            <div class="max-w-6xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-5">
                        <i class="fa-solid fa-industry text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Industrial material packaging</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Supports factory floors, workshops, and plant operations requiring reliable packaging for industrial materials.
                    </p>
                </div>

                <div class="bg-white p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-5">
                        <i class="fa-solid fa-boxes-stacked text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Commercial goods packaging</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Practical packaging capability for commercial goods, trade supply, and organized wholesale distribution.
                    </p>
                </div>

                <div class="bg-white p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-5">
                        <i class="fa-solid fa-dolly text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Bulk material handling</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Designed to assist facilities with efficient bulk packaging, staging, and internal material movement.
                    </p>
                </div>

                <div class="bg-white p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-5">
                        <i class="fa-solid fa-truck-ramp-box text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Storage and transportation</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Helps keep packaged contents protected and organized across warehousing, storage racks, and transit.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         PACKAGING SOLUTIONS BENEFITS
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-white border-t border-gray-200/60 font-sans">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-12 reveal-fade-up">
                <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                    Key Advantages
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-3">
                    Packaging Solutions Benefits
                </h2>
                <p class="text-gray-600 font-manrope text-base">
                    Practical manufacturing capabilities built around reliable handling and industrial procurement needs.
                </p>
            </div>

            <div class="max-w-6xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-gray-50 p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up text-center">
                    <div class="w-12 h-12 bg-brand-medium/15 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-box text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Industrial Packaging Solutions</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Purpose-focused packaging capability aligned with industrial and commercial facility workflows.
                    </p>
                </div>

                <div class="bg-gray-50 p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up text-center">
                    <div class="w-12 h-12 bg-brand-medium/15 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-hands-holding text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Material Handling Applications</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Supports straightforward filling, stacking, warehouse storage, and site dispatch routines.
                    </p>
                </div>

                <div class="bg-gray-50 p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up text-center">
                    <div class="w-12 h-12 bg-brand-medium/15 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-shield-halved text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Reliable Packaging</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Consistent production focus aimed at dependable containment during handling and transport.
                    </p>
                </div>

                <div class="bg-gray-50 p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up text-center">
                    <div class="w-12 h-12 bg-brand-medium/15 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-sliders text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Custom Requirements</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Direct B2B consultation to match your specific application and order quantity needs.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         CUSTOM PACKAGING REQUIREMENTS / INQUIRY SECTION
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-gray-50 border-t border-gray-200/60 font-sans">
        <div class="container mx-auto px-6">
            <div class="max-w-5xl mx-auto bg-white rounded-3xl border border-gray-200/80 p-8 sm:p-10 lg:p-12 shadow-sm reveal-fade-up">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-8 space-y-4">
                        <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest font-semibold">
                            Custom Requirements
                        </span>
                        <h2 class="text-2xl sm:text-3xl font-heading font-extrabold text-brand-dark">
                            Custom Packaging Requirements &amp; Inquiry
                        </h2>
                        <p class="text-gray-600 font-manrope text-base leading-relaxed">
                            Have a recurring industrial packaging need or specific material handling requirement? Share your application details and expected quantities with Merchant Brothers for direct review and quotation.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-200/70">
                                <p class="text-xs font-bold text-brand-medium uppercase tracking-wider font-subheading mb-1">01. Share Need</p>
                                <p class="text-xs text-gray-600 font-manrope">Describe your packaging application, handling context, and required quantity.</p>
                            </div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-200/70">
                                <p class="text-xs font-bold text-brand-medium uppercase tracking-wider font-subheading mb-1">02. Direct Review</p>
                                <p class="text-xs text-gray-600 font-manrope">Our manufacturing team reviews your requirement and operational needs.</p>
                            </div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-200/70">
                                <p class="text-xs font-bold text-brand-medium uppercase tracking-wider font-subheading mb-1">03. Fast Quote</p>
                                <p class="text-xs text-gray-600 font-manrope">Receive a tailored B2B quotation and direct coordination from Merchant Brothers.</p>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-4 flex flex-col gap-3">
                        <a href="<?= e($rfq_url) ?>"
                           class="btn-primary bg-brand-yellow text-brand-dark px-7 py-4 rounded-full font-btn font-bold text-sm hover:bg-brand-dark hover:text-white transition-all shadow-md inline-flex items-center justify-center gap-2.5 w-full">
                            <span>Request Quote</span>
                            <i class="fa-solid fa-paper-plane text-xs"></i>
                        </a>
                        <a href="/merchant-brothers/contact.php"
                           class="inline-flex items-center justify-center gap-2 bg-gray-100 hover:bg-gray-200 text-brand-dark px-7 py-3.5 rounded-full font-btn font-bold text-sm transition-all w-full">
                            <i class="fa-solid fa-headset text-brand-medium text-xs"></i>
                            <span>Speak With Our Team</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         CONTACT CTA BANNER
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-white border-t border-gray-200/60 font-sans">
        <div class="container mx-auto px-6">
            <div class="bg-gradient-to-r from-brand-dark via-brand-dark to-brand-medium rounded-3xl p-10 lg:p-14 relative overflow-hidden flex flex-col lg:flex-row items-center justify-between gap-8 text-white shadow-2xl">
                <div class="z-10 text-center lg:text-left max-w-2xl space-y-4">
                    <span class="inline-block px-3 py-1 rounded-full bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest">
                        Direct Manufacturing Inquiry
                    </span>
                    <h2 class="text-3xl sm:text-4xl font-heading font-extrabold">
                        Need Industrial Packaging Bags for Your Operations?
                    </h2>
                    <p class="text-base sm:text-lg text-brand-light/90 font-subheading font-medium">
                        Connect with Merchant Brothers for industrial material packaging, bulk handling, and custom requirement inquiries.
                    </p>
                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-5 pt-1 text-sm text-gray-200 font-manrope">
                        <?php if ($clean_phone !== ''): ?>
                        <a href="tel:<?= e($clean_phone) ?>" class="inline-flex items-center gap-2 hover:text-brand-yellow transition-colors">
                            <i class="fa-solid fa-phone text-brand-yellow text-xs"></i>
                            <span><?= e(SITE_PHONE) ?></span>
                        </a>
                        <?php endif; ?>
                        <a href="mailto:<?= e(SITE_EMAIL) ?>" class="inline-flex items-center gap-2 hover:text-brand-yellow transition-colors">
                            <i class="fa-solid fa-envelope text-brand-yellow text-xs"></i>
                            <span><?= e(SITE_EMAIL) ?></span>
                        </a>
                    </div>
                </div>

                <div class="z-10 shrink-0 flex flex-col sm:flex-row items-center gap-4 w-full lg:w-auto">
                    <a href="<?= e($rfq_url) ?>"
                       class="btn-primary bg-brand-yellow text-brand-dark px-9 py-4 rounded-full font-btn font-bold text-base hover:bg-white transition-all shadow-glow inline-flex items-center justify-center gap-2.5 w-full sm:w-auto">
                        <span>Request Quote</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    <a href="/merchant-brothers/contact.php"
                       class="inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/20 text-white border border-white/20 px-7 py-4 rounded-full font-btn font-bold text-sm transition-all w-full sm:w-auto">
                        <i class="fa-solid fa-address-book text-brand-yellow text-sm"></i>
                        <span>Contact Us</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/components/footer.php'; ?>
