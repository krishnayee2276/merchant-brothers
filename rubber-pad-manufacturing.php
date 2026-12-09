<?php
/**
 * Merchant Brothers – Anti Vibration Rubber Pad Manufacturing Page
 */
$page_title       = 'Anti Vibration Rubber Pad Manufacturing | Merchant Brothers';
$page_desc        = 'Merchant Brothers manufactures anti-vibration rubber pads designed to help reduce vibration transmission and absorb mechanical shock for industrial machinery and equipment mounting.';
$meta_description = $page_desc;
$current_page     = 'manufacturing';

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/merchant-brothers/'],
    ['name' => 'Anti Vibration Rubber Pad Manufacturing', 'url' => '/merchant-brothers/rubber-pad-manufacturing.php']
];

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';

$rfq_url = '/merchant-brothers/inquiry.php?product=' . urlencode('Anti Vibration Rubber Pad Manufacturing');
$pad_img = '/merchant-brothers/uploads/products/anti-vibration-rubber-mount-pad-300-300-25-mm.webp';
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
                    <li class="text-brand-yellow font-semibold">Anti Vibration Rubber Pad Manufacturing</li>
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
                        Anti Vibration Rubber Pad Manufacturing
                    </h1>

                    <p class="text-base sm:text-lg text-gray-200 font-manrope leading-relaxed max-w-2xl">
                        Merchant Brothers manufactures anti-vibration rubber pads designed to help reduce vibration transmission and absorb mechanical shock in industrial applications.
                    </p>

                    <p class="text-sm text-brand-light/90 font-subheading font-medium">
                        Suitable for industrial machinery, equipment mounting, and vibration isolation applications.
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
                            <img src="<?= e($pad_img) ?>"
                                 alt="Merchant Brothers Anti Vibration Rubber Pad Manufacturing"
                                 width="500"
                                 height="400"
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
                        Purpose-Built Rubber Pads for Industrial Equipment Mounting
                    </h2>
                    <p class="text-gray-600 font-manrope text-base leading-relaxed">
                        At Merchant Brothers, our in-house rubber pad manufacturing focuses on delivering dependable vibration isolation support for industrial environments. Each pad is produced to assist facilities in managing operational vibration and mechanical shock under stationary and rotating machinery.
                    </p>
                    <p class="text-gray-600 font-manrope text-base leading-relaxed">
                        Whether you are equipping a production floor, supporting heavy utility machinery, or addressing equipment mounting stability, our team works directly with industrial buyers to supply anti-vibration rubber pads aligned with your operational needs.
                    </p>
                </div>

                <div class="lg:col-span-5 reveal-fade-up">
                    <div class="bg-gray-50 rounded-3xl border border-gray-200/80 p-7 space-y-5 shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-2xl bg-brand-dark text-brand-yellow flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-layer-group text-lg"></i>
                            </div>
                            <div>
                                <h3 class="font-heading font-bold text-brand-dark text-lg">Manufacturing Focus</h3>
                                <p class="text-xs text-gray-500 font-subheading">Direct Industrial B2B Supply</p>
                            </div>
                        </div>
                        <ul class="space-y-3 text-sm text-gray-700 font-subheading">
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-check text-brand-medium mt-1 text-xs"></i>
                                <span>Dedicated in-house capability for industrial anti-vibration rubber pads</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-check text-brand-medium mt-1 text-xs"></i>
                                <span>Built to support vibration isolation and mechanical shock absorption</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-check text-brand-medium mt-1 text-xs"></i>
                                <span>Suitable for plant machinery, motors, pumps, and equipment bases</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <i class="fa-solid fa-circle-check text-brand-medium mt-1 text-xs"></i>
                                <span>Direct consultation for project and custom quantity requirements</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         APPLICATIONS SECTION
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-gray-50 border-t border-gray-200/60 font-sans">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-12 reveal-fade-up">
                <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                    Where It Works
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-3">
                    Applications
                </h2>
                <p class="text-gray-600 font-manrope text-base">
                    Suitable for industrial machinery, equipment mounting, and vibration isolation applications across plant and utility environments.
                </p>
            </div>

            <div class="max-w-6xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-5">
                        <i class="fa-solid fa-gears text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Industrial machinery</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Supports factory and workshop machinery bases where steady mounting helps control operational vibration.
                    </p>
                </div>

                <div class="bg-white p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-5">
                        <i class="fa-solid fa-fan text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Pumps and motors</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Suitable for mounting pumps, motors, and rotating assemblies to help dampen continuous running vibration.
                    </p>
                </div>

                <div class="bg-white p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-5">
                        <i class="fa-solid fa-cubes text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Equipment mounting</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Provides practical base support for industrial equipment installations requiring cushioned mounting pads.
                    </p>
                </div>

                <div class="bg-white p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up">
                    <div class="w-12 h-12 bg-brand-dark/5 rounded-xl flex items-center justify-center text-brand-dark mb-5">
                        <i class="fa-solid fa-wave-square text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Vibration isolation</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Helps reduce vibration transfer between industrial equipment and supporting floors or structural frames.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         BENEFITS SECTION
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-white border-t border-gray-200/60 font-sans">
        <div class="container mx-auto px-6">
            <div class="text-center max-w-3xl mx-auto mb-12 reveal-fade-up">
                <span class="inline-block px-3.5 py-1.5 rounded-lg bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3 font-semibold">
                    Key Advantages
                </span>
                <h2 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-3">
                    Benefits
                </h2>
                <p class="text-gray-600 font-manrope text-base">
                    Practical protection designed for reliable equipment support in industrial workspaces.
                </p>
            </div>

            <div class="max-w-6xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-gray-50 p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up text-center">
                    <div class="w-12 h-12 bg-brand-medium/15 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-compress text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Vibration reduction</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Designed to help reduce vibration transmission from operating industrial equipment.
                    </p>
                </div>

                <div class="bg-gray-50 p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up text-center">
                    <div class="w-12 h-12 bg-brand-medium/15 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-shield-halved text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Shock absorption</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Helps absorb mechanical shock generated during equipment startup, load shifts, and daily operation.
                    </p>
                </div>

                <div class="bg-gray-50 p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up text-center">
                    <div class="w-12 h-12 bg-brand-medium/15 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-anchor text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Equipment stability</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Supports stable equipment positioning and smoother mechanical operation on plant floors.
                    </p>
                </div>

                <div class="bg-gray-50 p-7 rounded-2xl border border-gray-200/80 shadow-sm hover:shadow-md transition-all reveal-fade-up text-center">
                    <div class="w-12 h-12 bg-brand-medium/15 rounded-xl flex items-center justify-center text-brand-dark mx-auto mb-4">
                        <i class="fa-solid fa-warehouse text-xl"></i>
                    </div>
                    <h3 class="font-heading font-bold text-brand-dark text-lg mb-2">Industrial use</h3>
                    <p class="text-gray-600 text-sm font-manrope leading-relaxed">
                        Manufactured specifically for practical deployment across industrial machinery and utility setups.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         MANUFACTURING CAPABILITY & CUSTOM REQUIREMENT INQUIRY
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
                            Custom Manufacturing &amp; Requirement Inquiry
                        </h2>
                        <p class="text-gray-600 font-manrope text-base leading-relaxed">
                            Have a specific equipment mounting requirement or bulk manufacturing inquiry? Share your application details, quantity requirements, or drawings with our team, and we will review your requirement directly.
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-200/70">
                                <p class="text-xs font-bold text-brand-medium uppercase tracking-wider font-subheading mb-1">01. Share Need</p>
                                <p class="text-xs text-gray-600 font-manrope">Tell us your machinery type, mounting context, and required quantity.</p>
                            </div>
                            <div class="bg-gray-50 rounded-2xl p-4 border border-gray-200/70">
                                <p class="text-xs font-bold text-brand-medium uppercase tracking-wider font-subheading mb-1">02. Direct Review</p>
                                <p class="text-xs text-gray-600 font-manrope">Our manufacturing team evaluates your application and custom requirements.</p>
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
                        Need Anti-Vibration Rubber Pads for Your Facility?
                    </h2>
                    <p class="text-base sm:text-lg text-brand-light/90 font-subheading font-medium">
                        Send us your requirement for industrial machinery, pumps, motors, or custom vibration isolation support.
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
