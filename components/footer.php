<?php
/**
 * components/footer.php – Enterprise Footer + Floating WhatsApp
 */
$f_site_name = get_setting('site_name', 'Merchant Brothers');
$f_phone     = get_setting('site_phone', '8128464275');
$f_email     = get_setting('site_email', 'info.merchantbrothers@gmail.com');
$f_address   = get_setting('site_address', 'FF-23, Kanku Complex, Modhera Road, Mehsana - 384002');
$f_logo      = get_setting('site_logo');
$f_default_logo = '/assets/images/logo.png';
if (file_exists(__DIR__ . '/../assets/images/merchant-brothers-exact-current-logo-white-transparent.png')) {
    $f_default_logo = '/assets/images/merchant-brothers-exact-current-logo-white-transparent.png';
} elseif (file_exists(__DIR__ . '/../assets/images/merchant-brothers-exact-same-design-transparent-white.png')) {
    $f_default_logo = '/assets/images/merchant-brothers-exact-same-design-transparent-white.png';
}
$f_logo_rel  = !empty($f_logo) ? '/uploads/'.ltrim(e($f_logo), '/') : $f_default_logo;
$f_logo_sys  = __DIR__ . '/..' . str_replace('/merchant-brothers', '', $f_logo_rel);
$f_logo_ver  = file_exists($f_logo_sys) ? filemtime($f_logo_sys) : time();
$f_logo_src  = '/merchant-brothers' . $f_logo_rel . '?v=' . $f_logo_ver;
$f_ig        = get_setting('social_instagram', 'https://www.instagram.com/merch_antbrothers');
$f_li        = get_setting('social_linkedin',  'https://www.linkedin.com/in/hardik-nayi-771355422');
$f_wa        = 'https://wa.me/918128464275?text=Hello%20Merchant%20Brothers%2C%20I%20have%20an%20inquiry.';

// Company profile PDF
$company_profile = get_setting('company_profile');
$profile_url     = !empty($company_profile) ? '/merchant-brothers/uploads/'.$company_profile : null;

// Footer categories
$f_cats = [];
try {
    $fs = getPDO()->query("SELECT name, slug FROM categories WHERE status='active' ORDER BY sort_order ASC, name ASC LIMIT 6");
    $f_cats = $fs ? $fs->fetchAll() : [];
} catch (\Throwable $t) {}
?>

<!-- ══════════════════════════════════════════════
     FLOATING WHATSAPP
══════════════════════════════════════════════ -->
<a href="<?= $f_wa ?>" target="_blank" rel="noopener noreferrer"
   class="whatsapp-float" title="Chat with us on WhatsApp">
    <i class="fa-brands fa-whatsapp"></i>
    <span class="wa-tooltip">Chat with us</span>
</a>

<!-- ══════════════════════════════════════════════
     SITE FOOTER
══════════════════════════════════════════════ -->
<footer class="bg-brand-dark text-white pt-12 sm:pt-16 pb-8 border-t border-white/8">
    <div class="container mx-auto px-5 lg:px-8">

        <!-- Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-6 sm:gap-8 mb-10 sm:mb-12">

            <!-- Brand -->
            <div class="lg:col-span-1 pb-4 sm:pb-0 border-b border-white/8 sm:border-0">
                <a href="/merchant-brothers/index.php" class="inline-block mb-4 sm:mb-5 group w-fit" aria-label="Merchant Brothers Home">
                    <img src="<?= $f_logo_src ?>"
                         alt="<?= e($f_site_name) ?> Industrial Solutions"
                         class="h-10 sm:h-12 w-auto object-contain transition-transform duration-300 group-hover:scale-105"
                         onerror="this.src='/merchant-brothers/assets/images/logo.png'">
                </a>
                <p class="text-sm text-white/55 leading-relaxed mb-5 sm:mb-6 font-subheading">
                    Authorized B2B importer &amp; distributor of industrial automation, electrical, and pneumatic components.
                </p>

                <!-- Social -->
                <div class="flex gap-3">
                    <?php if ($f_ig): ?>
                    <a href="<?= e($f_ig) ?>" target="_blank" aria-label="Instagram"
                       class="w-9 h-9 rounded-xl bg-white/8 hover:bg-brand-yellow hover:text-brand-dark flex items-center justify-center text-white transition-all duration-300">
                        <i class="fa-brands fa-instagram text-sm"></i>
                    </a>
                    <?php endif; ?>
                    <?php if ($f_li): ?>
                    <a href="<?= e($f_li) ?>" target="_blank" aria-label="LinkedIn"
                       class="w-9 h-9 rounded-xl bg-white/8 hover:bg-brand-yellow hover:text-brand-dark flex items-center justify-center text-white transition-all duration-300">
                        <i class="fa-brands fa-linkedin-in text-sm"></i>
                    </a>
                    <?php endif; ?>
                    <a href="<?= $f_wa ?>" target="_blank" aria-label="WhatsApp"
                       class="w-9 h-9 rounded-xl bg-white/8 hover:bg-[#25D366] flex items-center justify-center text-white transition-all duration-300">
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                    </a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="border-b border-white/8 sm:border-0 pb-3 sm:pb-0">
                <button type="button" class="w-full flex items-center justify-between py-1 sm:py-0 text-left sm:pointer-events-none footer-accordion-btn">
                    <h4 class="text-xs font-nav font-semibold uppercase tracking-widest text-brand-yellow sm:mb-5">Quick Links</h4>
                    <i class="fa-solid fa-chevron-down text-xs text-brand-yellow/80 sm:hidden transition-transform duration-300"></i>
                </button>
                <ul class="footer-accordion-content hidden sm:block space-y-3 pt-3 sm:pt-0 text-sm text-white/60 font-subheading">
                    <li><a href="/merchant-brothers/index.php"         class="hover:text-white transition-colors">Home</a></li>
                    <li><a href="/merchant-brothers/about.php"         class="hover:text-white transition-colors">About Us</a></li>
                    <li><a href="/merchant-brothers/manufacturing.php" class="hover:text-white transition-colors">Manufacturing</a></li>
                    <li><a href="/merchant-brothers/products.php"      class="hover:text-white transition-colors">Product Catalog</a></li>
                    <li><a href="/merchant-brothers/contact.php"       class="hover:text-white transition-colors">Contact Us</a></li>
                    <li><a href="/merchant-brothers/inquiry.php"       class="hover:text-white transition-colors">Request a Quote</a></li>
                </ul>
            </div>

            <!-- Catalogs -->
            <div class="border-b border-white/8 sm:border-0 pb-3 sm:pb-0">
                <button type="button" class="w-full flex items-center justify-between py-1 sm:py-0 text-left sm:pointer-events-none footer-accordion-btn">
                    <h4 class="text-xs font-nav font-semibold uppercase tracking-widest text-brand-yellow sm:mb-5">Catalogs</h4>
                    <i class="fa-solid fa-chevron-down text-xs text-brand-yellow/80 sm:hidden transition-transform duration-300"></i>
                </button>
                <ul class="footer-accordion-content hidden sm:block space-y-3 pt-3 sm:pt-0 text-sm text-white/60 font-subheading">
                    <?php if (doc_exists('company-profile-domestic.pdf')): ?>
                    <li>
                        <a href="/merchant-brothers/assets/docs/company-profile-domestic.pdf"
                           download="Merchant-Brothers-Company-Profile-Domestic.pdf"
                           target="_blank"
                           class="hover:text-white transition-colors flex items-center gap-2">
                            <i class="fa-solid fa-file-pdf text-brand-yellow text-xs"></i> Company Profile / Domestic Catalog
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (doc_exists('import-catalog.pdf')): ?>
                    <li>
                        <a href="/merchant-brothers/assets/docs/import-catalog.pdf"
                           download="Merchant-Brothers-Import-Catalog.pdf"
                           target="_blank"
                           class="hover:text-white transition-colors flex items-center gap-2">
                            <i class="fa-solid fa-file-pdf text-brand-yellow text-xs"></i> Import Catalog
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php if (!doc_exists('company-profile-domestic.pdf') && !doc_exists('import-catalog.pdf')): ?>
                    <li class="text-xs text-white/40 italic">PDF Catalogs available upon request</li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Categories -->
            <div class="border-b border-white/8 sm:border-0 pb-3 sm:pb-0">
                <button type="button" class="w-full flex items-center justify-between py-1 sm:py-0 text-left sm:pointer-events-none footer-accordion-btn">
                    <h4 class="text-xs font-nav font-semibold uppercase tracking-widest text-brand-yellow sm:mb-5">Categories</h4>
                    <i class="fa-solid fa-chevron-down text-xs text-brand-yellow/80 sm:hidden transition-transform duration-300"></i>
                </button>
                <ul class="footer-accordion-content hidden sm:block space-y-3 pt-3 sm:pt-0 text-sm text-white/60 font-subheading">
                    <?php foreach ($f_cats as $fc): ?>
                    <li>
                        <a href="/merchant-brothers/products.php?cat=<?= urlencode($fc['slug']) ?>"
                           class="hover:text-white transition-colors">
                            <?= e($fc['name']) ?>
                        </a>
                    </li>
                    <?php endforeach; ?>
                    <?php if (empty($f_cats)): ?>
                    <li><a href="/merchant-brothers/products.php" class="hover:text-white transition-colors">All Products</a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- Contact Info -->
            <div class="pb-3 sm:pb-0">
                <button type="button" class="w-full flex items-center justify-between py-1 sm:py-0 text-left sm:pointer-events-none footer-accordion-btn">
                    <h4 class="text-xs font-nav font-semibold uppercase tracking-widest text-brand-yellow sm:mb-5">Contact</h4>
                    <i class="fa-solid fa-chevron-down text-xs text-brand-yellow/80 sm:hidden transition-transform duration-300"></i>
                </button>
                <ul class="footer-accordion-content hidden sm:block space-y-4 pt-3 sm:pt-0 text-sm text-white/60 font-subheading">
                    <li class="flex items-start gap-3">
                        <i class="fa-solid fa-location-dot text-brand-yellow mt-0.5 shrink-0 text-xs"></i>
                        <span class="leading-relaxed"><?= nl2br(e($f_address)) ?></span>
                    </li>
                    <?php if ($f_phone): ?>
                    <li class="flex items-center gap-3">
                        <i class="fa-solid fa-phone text-brand-yellow shrink-0 text-xs"></i>
                        <a href="tel:<?= e($f_phone) ?>" class="hover:text-white transition-colors"><?= e($f_phone) ?></a>
                    </li>
                    <?php endif; ?>
                    <?php if ($f_email): ?>
                    <li class="flex items-center gap-3">
                        <i class="fa-solid fa-envelope text-brand-yellow shrink-0 text-xs"></i>
                        <a href="mailto:<?= e($f_email) ?>" class="hover:text-white transition-colors"><?= e($f_email) ?></a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>

        </div><!-- /grid -->

        <!-- Bottom bar -->
        <div class="border-t border-white/8 pt-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-white/40 font-nav">
            <p>&copy; <?= date('Y') ?> Merchant Brothers. All rights reserved.</p>
            <div class="flex items-center gap-5">
                <a href="<?= e(defined('BASE_PATH') ? BASE_PATH : '/merchant-brothers') ?>/privacy-policy.php" class="hover:text-white transition-colors">Privacy Policy</a>
                <a href="<?= e(defined('BASE_PATH') ? BASE_PATH : '/merchant-brothers') ?>/terms-of-service.php" class="hover:text-white transition-colors">Terms &amp; Conditions</a>
            </div>
        </div>

    </div>
</footer>

<script>
(function(){
    document.querySelectorAll('.footer-accordion-btn').forEach(function(btn){
        btn.addEventListener('click', function(){
            if (window.innerWidth >= 640) return;
            var content = btn.nextElementSibling;
            var icon = btn.querySelector('.fa-chevron-down');
            if (content) {
                var isHidden = content.classList.toggle('hidden');
                if (icon) {
                    icon.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(180deg)';
                }
            }
        });
    });
})();
</script>

<!-- MB Assistant Widget -->
<?php require_once __DIR__ . '/assistant.php'; ?>

<!-- Scroll reveal + main JS -->
<script src="/merchant-brothers/assets/js/main.js"></script>
</body>
</html>
