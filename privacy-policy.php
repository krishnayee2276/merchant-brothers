<?php
$current_page = 'privacy';
$page_title   = 'Privacy Policy – Merchant Brothers';
$page_desc    = 'Privacy Policy for Merchant Brothers Industrial Solutions. Learn how we handle B2B inquiry, quotation, and contact information.';
$basePath     = defined('BASE_PATH') ? BASE_PATH : '/merchant-brothers';
$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Privacy Policy', 'url' => '/privacy-policy.php']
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
                Legal &amp; Compliance
            </span>
            <h1 class="text-4xl md:text-5xl font-heading font-extrabold mb-4">Privacy Policy</h1>
            <p class="text-brand-light/85 max-w-2xl mx-auto font-subheading text-base">
                How Merchant Brothers collects, uses, and protects business and contact information submitted through our platform.
            </p>
            <p class="text-xs text-brand-yellow/90 font-nav uppercase tracking-wider mt-4">
                Last Updated: December 10, 2026
            </p>
        </div>
    </section>

    <!-- ═══════════════════════════════════════════════
         PRIVACY POLICY CONTENT
         ═══════════════════════════════════════════════ -->
    <section class="py-16 md:py-20 bg-gray-50">
        <div class="container mx-auto px-5 sm:px-6 max-w-4xl">
            <div class="bg-white rounded-3xl border border-gray-200/80 shadow-sm p-7 sm:p-10 md:p-12 space-y-8 text-gray-700 font-manrope leading-relaxed">

                <div>
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">1</span>
                        Overview
                    </h2>
                    <p class="text-sm sm:text-base">
                        Merchant Brothers (&ldquo;we&rdquo;, &ldquo;our&rdquo;, or &ldquo;us&rdquo;) respects the privacy of visitors, industrial buyers, and business partners using our website. This Privacy Policy explains what information is collected when you browse our catalog, submit a Request for Quote (RFQ), send a contact inquiry, or use the MB Assistant, and how that information is handled.
                    </p>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">2</span>
                        Information We Collect
                    </h2>
                    <p class="text-sm sm:text-base mb-3">We collect only the information you voluntarily provide or that is technically necessary to operate the website securely:</p>
                    <ul class="list-disc pl-6 space-y-2 text-sm sm:text-base text-gray-600">
                        <li><strong>Inquiry &amp; RFQ Details:</strong> Name, company name, business email address, phone number, city/state/country, product or part numbers, quantities, project requirements, and technical files you upload (such as PDF, DOC, DOCX, PNG, or JPG specifications).</li>
                        <li><strong>Contact Messages:</strong> Name, company, email, phone number, subject, and message content submitted via the Contact page.</li>
                        <li><strong>MB Assistant Queries:</strong> Product search queries and conversation context used during your active browsing session to return relevant catalog matches.</li>
                        <li><strong>Technical &amp; Security Data:</strong> Essential session identifiers, CSRF security tokens, and temporary rate-limiting counters (hashed IP/session timestamps) used to protect forms and APIs from automated abuse.</li>
                    </ul>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">3</span>
                        How We Use Your Information
                    </h2>
                    <ul class="list-disc pl-6 space-y-2 text-sm sm:text-base text-gray-600">
                        <li>To review technical specifications, check part availability, and prepare formal B2B quotations.</li>
                        <li>To respond to engineering support requests, manufacturing inquiries, and customer communications via your preferred contact method.</li>
                        <li>To maintain website reliability, prevent spam or unauthorized access, and troubleshoot server errors.</li>
                    </ul>
                    <p class="text-sm sm:text-base mt-3">
                        We do <strong>not</strong> sell, rent, or trade your contact details or inquiry records to third-party marketers.
                    </p>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">4</span>
                        Cookies &amp; Sessions
                    </h2>
                    <p class="text-sm sm:text-base">
                        Our website uses essential PHP session cookies strictly for form security (CSRF token validation), submission cooldowns, MB Assistant session continuity, and authenticated administrator access. You can disable cookies in your browser settings, though interactive forms and security checks may not function properly without them.
                    </p>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">5</span>
                        Data Security &amp; Retention
                    </h2>
                    <p class="text-sm sm:text-base">
                        We apply technical safeguards including parameterized database queries, input validation, restricted upload directories (disabling script execution), and authenticated admin access controls. Inquiry and contact records are retained only as long as needed to fulfill commercial quotations, engineering follow-ups, and standard business recordkeeping.
                    </p>
                </div>

                <div class="border-t border-gray-100 pt-7">
                    <h2 class="text-xl sm:text-2xl font-heading font-bold text-brand-dark mb-3 flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-dark/10 text-brand-dark flex items-center justify-center text-sm shrink-0">6</span>
                        Your Rights &amp; Contact Information
                    </h2>
                    <p class="text-sm sm:text-base mb-4">
                        You may request access to, correction of, or deletion of business contact information you have submitted to us by reaching out directly:
                    </p>
                    <div class="bg-gray-50 rounded-2xl p-5 border border-gray-200/70 text-sm space-y-2">
                        <p><strong class="text-brand-dark">Merchant Brothers</strong></p>
                        <p><i class="fa-solid fa-location-dot text-brand-medium mr-2"></i><?= e($contactAddress) ?></p>
                        <p><i class="fa-solid fa-envelope text-brand-medium mr-2"></i><a href="mailto:<?= e($contactEmail) ?>" class="text-brand-dark font-semibold hover:underline"><?= e($contactEmail) ?></a></p>
                        <p><i class="fa-solid fa-phone text-brand-medium mr-2"></i><a href="tel:<?= e($contactPhone) ?>" class="text-brand-dark font-semibold hover:underline"><?= e($contactPhone) ?></a></p>
                    </div>
                </div>

                <div class="border-t border-gray-100 pt-6 flex flex-wrap items-center justify-between gap-4">
                    <a href="<?= e($basePath) ?>/terms-of-service.php" class="text-sm font-semibold text-brand-dark hover:text-brand-medium transition-colors inline-flex items-center gap-2">
                        <span>View Terms &amp; Conditions</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    <a href="<?= e($basePath) ?>/contact.php" class="inline-flex items-center gap-2 bg-brand-dark text-white px-5 py-2.5 rounded-full text-xs font-btn font-bold hover:bg-brand-medium transition-colors">
                        <span>Contact Support</span>
                        <i class="fa-solid fa-envelope text-xs"></i>
                    </a>
                </div>

            </div>
        </div>
    </section>

<?php require_once __DIR__ . '/components/footer.php'; ?>
