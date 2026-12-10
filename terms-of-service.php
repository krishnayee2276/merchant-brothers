<?php
$current_page = 'terms';
$page_title   = 'Terms & Conditions – Merchant Brothers';
$page_desc    = 'Terms and Conditions governing the use of the Merchant Brothers website, product catalog, B2B quotations, and custom manufacturing inquiries.';
$basePath     = defined('BASE_PATH') ? BASE_PATH : '/merchant-brothers';
$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Terms & Conditions', 'url' => '/terms-of-service.php']
];

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$contactEmail   = get_setting('site_email', defined('SITE_EMAIL') ? SITE_EMAIL : 'info.merchantbrothers@gmail.com');
$contactPhone   = get_setting('site_phone', defined('SITE_PHONE') ? SITE_PHONE : '8128464275');
$contactAddress = get_setting('site_address', defined('SITE_ADDRESS') ? SITE_ADDRESS : 'Mehsana, Gujarat, India');

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

    <!-- ═══════════════════════════════════════════════
         PAGE HEADER
         ═══════════════════════════════════════════════ -->
    <section class="pt-32 pb-16 bg-brand-dark text-white relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-b from-black/20 to-brand-dark"></div>
        <div class="container mx-auto px-6 relative z-10 text-center max-w-4xl reveal-fade-up">
            <span class="inline-block px-3.5 py-1 rounded-full bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-3 border border-white/10">
                B2B Commercial Terms
            </span>
            <h1 class="text-4xl md:text-5xl font-heading font-extrabold mb-4">Terms &amp; Conditions</h1>
            <p class="text-brand-light/85 max-w-2xl mx-auto font-subheading text-base">
                General terms governing access to the Merchant Brothers website, product specifications, and quotation requests.
            </p>
            <p class="text-xs text-brand-yellow/90 font-nav uppercase tracking-wider mt-4">
                Last Updated: December 10, 2026
            </p>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         TERMS & CONDITIONS CONTENT
         ═══════════════════════════════════════════════ -->
    <section class="py-16 md:py-20 bg-gray-50">
        <div class="container mx-auto px-5 sm:px-6 max-w-4xl">
            <div class="bg-white rounded-3xl border border-gray-200/80 shadow-sm p-7 sm:p-10 md:p-12 space-y-8 text-gray-700 font-manrope leading-relaxed">

                <div>
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">1</span>
                        Acceptance of Terms
                    </h2>
                    <p class="text-sm sm:text-base">
                        By accessing or using the Merchant Brothers website, browsing our industrial product catalog, or submitting a Request for Quote (RFQ) or contact inquiry, you agree to comply with these Terms &amp; Conditions. If you are using this website on behalf of a company or organization, you confirm that you are authorized to submit business inquiries on its behalf.
                    </p>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">2</span>
                        Product Catalog &amp; B2B Quotations
                    </h2>
                    <ul class="list-disc pl-6 space-y-2 text-sm sm:text-base text-gray-600">
                        <li>Product descriptions, part numbers, images, and technical specifications on this website are provided for general commercial reference and inquiry purposes.</li>
                        <li>Submitting an RFQ through our website or MB Assistant does not constitute a binding purchase contract. Pricing, Minimum Order Quantities (MOQ), stock availability, lead times, and delivery terms are confirmed only in a formal written quotation issued by Merchant Brothers.</li>
                        <li>For custom-manufactured items (including industrial lighting, anti-vibration rubber pads, and industrial packaging bags), final specifications and tolerances are governed by mutually approved drawings or order confirmations.</li>
                    </ul>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">3</span>
                        Intellectual Property &amp; OEM Trademarks
                    </h2>
                    <p class="text-sm sm:text-base">
                        All website design, custom copy, logos, and catalog compilations belong to Merchant Brothers unless otherwise stated. Third-party manufacturer names, brand names, and OEM part numbers referenced in the catalog remain the property of their respective owners and are used solely to identify industrial components and compatibility.
                    </p>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">4</span>
                        Acceptable Use &amp; Website Security
                    </h2>
                    <p class="text-sm sm:text-base mb-3">When using this website, you agree not to:</p>
                    <ul class="list-disc pl-6 space-y-2 text-sm sm:text-base text-gray-600">
                        <li>Attempt unauthorized access to the admin panel, database, server directories, or restricted endpoints.</li>
                        <li>Upload malicious, executable, or unlawful files through the RFQ attachment system.</li>
                        <li>Send automated flood requests, bypass rate limits, or disrupt normal website operation.</li>
                    </ul>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">5</span>
                        Limitation of Liability
                    </h2>
                    <p class="text-sm sm:text-base">
                        While we strive to keep catalog data and website availability accurate and uninterrupted, the website is provided on an &ldquo;as available&rdquo; basis. Merchant Brothers is not liable for indirect, incidental, or consequential damages arising from temporary website unavailability or reliance on preliminary online catalog descriptions prior to formal quotation and technical verification.
                    </p>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">6</span>
                        Governing Law &amp; Contact
                    </h2>
                    <p class="text-sm sm:text-base mb-4">
                        These Terms &amp; Conditions are governed by the applicable laws of India, with jurisdiction in Mehsana, Gujarat. For questions regarding these terms or formal commercial agreements, please contact us:
                    </p>
                    <div class="bg-gray-50 rounded-2xl p-5 border border-gray-200/70 text-sm space-y-2">
                        <p><strong class="text-brand-dark">Merchant Brothers</strong></p>
                        <p><i class="fa-solid fa-location-dot text-brand-medium mr-2"></i><?= e($contactAddress) ?></p>
                        <p><i class="fa-solid fa-envelope text-brand-medium mr-2"></i><a href="mailto:<?= e($contactEmail) ?>" class="text-brand-dark font-semibold hover:underline"><?= e($contactEmail) ?></a></p>
                        <p><i class="fa-solid fa-phone text-brand-medium mr-2"></i><a href="tel:<?= e($contactPhone) ?>" class="text-brand-dark font-semibold hover:underline"><?= e($contactPhone) ?></a></p>
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-6 flex flex-wrap items-center justify-between gap-4">
                    <a href="<?= e($basePath) ?>/privacy-policy.php" class="text-sm font-semibold text-brand-dark hover:text-brand-medium transition-colors inline-flex items-center gap-2">
                        <span>View Privacy Policy</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    <a href="<?= e($basePath) ?>/inquiry.php" class="inline-flex items-center gap-2 bg-brand-yellow text-brand-dark px-5 py-2.5 rounded-full text-xs font-btn font-bold hover:bg-brand-dark hover:text-white transition-colors">
                        <span>Request a Quote</span>
                        <i class="fa-solid fa-paper-plane text-xs"></i>
                    </a>
                </div>

            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/components/footer.php'; ?>
