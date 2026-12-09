<?php
/**
 * components/navbar.php – Clean enterprise header (no top info bar)
 */
$nav_categories = [];
try {
    $pdo_nav = getPDO();
    $stmt_nav = $pdo_nav->query("SELECT name, slug FROM categories WHERE status='active' ORDER BY sort_order ASC, name ASC");
    $nav_categories = $stmt_nav ? $stmt_nav->fetchAll() : [];
} catch (\Throwable $t) {}

$site_name_nav = get_setting('site_name', 'Merchant Brothers');
$logo_filename  = 'merchant-brothers-exact-current-logo-white-transparent.png';
$logo_disk_file = __DIR__ . '/../assets/images/' . $logo_filename;
if (!file_exists($logo_disk_file)) {
    $logo_filename  = 'merchant-brothers-exact-same-design-transparent-white.png';
    $logo_disk_file = __DIR__ . '/../assets/images/' . $logo_filename;
}
if (!file_exists($logo_disk_file)) {
    $logo_filename  = 'logo.png';
    $logo_disk_file = __DIR__ . '/../assets/images/' . $logo_filename;
}
$logo_ver      = file_exists($logo_disk_file) ? filemtime($logo_disk_file) : time();
$logo_src      = '/merchant-brothers/assets/images/' . $logo_filename . '?v=' . $logo_ver;
$cur           = $GLOBALS['current_page'] ?? '';
?>

<header id="header" class="fixed w-full z-50 bg-brand-dark/95 backdrop-blur-md text-white">
    <div class="container mx-auto px-5 lg:px-8 h-18 flex items-center justify-between" style="height:72px;">

        <!-- ── Logo ── -->
        <a href="/merchant-brothers/index.php" class="flex items-center group shrink-0 py-0.5" aria-label="Merchant Brothers Home">
            <img src="<?= $logo_src ?>"
                 alt="<?= e($site_name_nav) ?> Industrial Solutions"
                 class="h-10 sm:h-14 md:h-[66px] max-w-[200px] sm:max-w-[290px] md:max-w-[320px] w-auto object-contain transition-transform duration-300 group-hover:scale-105"
                 onerror="this.src='/merchant-brothers/assets/images/logo.png'">
        </a>

        <!-- ── Desktop Nav ── -->
        <nav class="hidden lg:flex items-center gap-7 font-nav">

            <a href="/merchant-brothers/index.php"
               class="nav-link-animated text-sm py-2 transition-colors <?= $cur==='index' ? 'text-brand-yellow active' : 'text-white/85 hover:text-white' ?>">
                Home
            </a>

            <a href="/merchant-brothers/about.php"
               class="nav-link-animated text-sm py-2 transition-colors <?= $cur==='about' ? 'text-brand-yellow active' : 'text-white/85 hover:text-white' ?>">
                About
            </a>

            <!-- Products dropdown -->
            <div class="relative group">
                <a href="/merchant-brothers/products.php"
                   class="nav-link-animated flex items-center gap-1.5 text-sm py-2 transition-colors <?= $cur==='products' ? 'text-brand-yellow active' : 'text-white/85 hover:text-white' ?>">
                    Products
                    <i class="fa-solid fa-chevron-down text-[9px] opacity-60 transition-transform duration-300 group-hover:rotate-180"></i>
                </a>
                <div class="dropdown-menu absolute top-full left-0 mt-2 w-80 max-w-xs sm:w-88 bg-[#0E342D] border border-brand-yellow/30 rounded-2xl shadow-[0_20px_50px_rgba(0,0,0,0.65)] py-2.5 z-[100] backdrop-blur-xl">
                    <a href="/merchant-brothers/products.php"
                       class="flex items-center justify-between px-4 py-2.5 text-xs font-bold uppercase tracking-wider transition-colors rounded-xl mx-2 <?= ($cur==='products' && empty($_GET['cat'])) ? 'bg-brand-yellow/20 text-brand-yellow border-l-2 border-brand-yellow' : 'text-brand-yellow hover:bg-white/10' ?>">
                        <span>All Products</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                    <?php if (!empty($nav_categories)): ?>
                    <div class="h-px bg-white/10 my-2 mx-3"></div>
                    <?php foreach ($nav_categories as $nc):
                        $isCatActive = (isset($_GET['cat']) && $_GET['cat'] === $nc['slug']);
                    ?>
                    <a href="/merchant-brothers/products.php?cat=<?= urlencode($nc['slug']) ?>"
                       class="flex items-center justify-between px-4 py-2.5 text-xs font-medium transition-all rounded-xl mx-2 <?= $isCatActive ? 'bg-brand-yellow/20 text-brand-yellow font-bold border-l-2 border-brand-yellow' : 'text-white/90 hover:text-white hover:bg-white/10' ?>">
                        <span><?= e($nc['name']) ?></span>
                        <?php if ($isCatActive): ?>
                        <i class="fa-solid fa-check text-[10px] text-brand-yellow"></i>
                        <?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <a href="/merchant-brothers/contact.php"
               class="nav-link-animated text-sm py-2 transition-colors <?= $cur==='contact' ? 'text-brand-yellow active' : 'text-white/85 hover:text-white' ?>">
                Contact
            </a>

        </nav>

        <!-- ── CTA + Hamburger ── -->
        <div class="flex items-center gap-3">
            <a href="/merchant-brothers/inquiry.php"
               class="hidden sm:inline-flex btn-primary items-center gap-2 bg-brand-yellow text-brand-dark px-5 py-2.5 rounded-full text-sm font-btn font-semibold hover:bg-white transition-all shadow-md">
                <span>Request Quote</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>

            <button id="mobile-menu-btn"
                    class="lg:hidden w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-white hover:bg-white/20 transition-colors focus:outline-none"
                    aria-label="Open menu">
                <i class="fa-solid fa-bars text-base"></i>
            </button>
        </div>

    </div><!-- /row -->

    <!-- ── Mobile Menu ── -->
    <div id="mobile-menu" class="lg:hidden bg-brand-dark/98 backdrop-blur-xl border-t border-white/8 px-5 pb-6 pt-3 shadow-2xl">
        <nav class="flex flex-col gap-1 font-nav text-[15px]">
            <a href="/merchant-brothers/index.php"
               class="py-3 px-3 rounded-xl <?= $cur==='index' ? 'text-brand-yellow font-semibold' : 'text-white/90 hover:bg-white/8' ?> transition-colors">
                Home
            </a>
            <a href="/merchant-brothers/about.php"
               class="py-3 px-3 rounded-xl <?= $cur==='about' ? 'text-brand-yellow font-semibold' : 'text-white/90 hover:bg-white/8' ?> transition-colors">
                About
            </a>

            <!-- Products + Expandable Submenu -->
            <div>
                <div class="flex items-center justify-between rounded-xl <?= $cur==='products' ? 'text-brand-yellow font-semibold' : 'text-white/90 hover:bg-white/8' ?> transition-colors">
                    <a href="/merchant-brothers/products.php" class="py-3 px-3 flex-1">
                        Products
                    </a>
                    <button type="button" id="mobile-products-toggle" class="p-3 text-white/70 hover:text-white focus:outline-none" aria-label="Toggle Products Submenu">
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-300"></i>
                    </button>
                </div>
                <div id="mobile-products-submenu" class="hidden pl-4 pr-1 flex flex-col gap-1 border-l-2 border-brand-yellow/30 ml-3 my-1 max-h-56 overflow-y-auto">
                    <a href="/merchant-brothers/products.php"
                       class="py-2 px-3 text-xs font-bold uppercase tracking-wider text-brand-yellow hover:bg-white/10 rounded-xl transition-colors">
                        All Products
                    </a>
                    <?php if (!empty($nav_categories)): ?>
                    <?php foreach ($nav_categories as $nc):
                        $isCatActive = (isset($_GET['cat']) && $_GET['cat'] === $nc['slug']);
                    ?>
                    <a href="/merchant-brothers/products.php?cat=<?= urlencode($nc['slug']) ?>"
                       class="py-2 px-3 text-xs font-medium rounded-xl transition-colors <?= $isCatActive ? 'text-brand-yellow font-bold bg-white/10' : 'text-white/80 hover:text-white hover:bg-white/8' ?>">
                        <?= e($nc['name']) ?>
                    </a>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <a href="/merchant-brothers/contact.php"
               class="py-3 px-3 rounded-xl <?= $cur==='contact' ? 'text-brand-yellow font-semibold' : 'text-white/90 hover:bg-white/8' ?> transition-colors">
                Contact
            </a>
            <div class="pt-3 border-t border-white/8 mt-2">
                <a href="/merchant-brothers/inquiry.php"
                   class="btn-primary flex items-center justify-center gap-2 bg-brand-yellow text-brand-dark py-3.5 rounded-xl font-btn font-bold text-sm">
                    <i class="fa-solid fa-file-alt text-xs"></i> Request a Quote
                </a>
            </div>
        </nav>
    </div>

</header>

<script>
(function(){
    var btn        = document.getElementById('mobile-menu-btn');
    var menu       = document.getElementById('mobile-menu');
    var prodToggle = document.getElementById('mobile-products-toggle');
    var prodSub    = document.getElementById('mobile-products-submenu');

    function closeMenu() {
        if (menu && menu.classList.contains('open')) {
            menu.classList.remove('open');
            var icon = btn ? btn.querySelector('i') : null;
            if(icon){
                icon.classList.remove('fa-xmark');
                icon.classList.add('fa-bars');
            }
        }
    }

    if (btn && menu) {
        btn.addEventListener('click', function(e){
            e.stopPropagation();
            var isOpen = menu.classList.toggle('open');
            var icon = btn.querySelector('i');
            if(icon){
                if(isOpen) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-xmark');
                } else {
                    icon.classList.remove('fa-xmark');
                    icon.classList.add('fa-bars');
                }
            }
        });

        menu.addEventListener('click', function(e){
            var link = e.target.closest('a');
            if(link) {
                closeMenu();
            }
        });

        document.addEventListener('click', function(e){
            var header = document.getElementById('header');
            if(header && !header.contains(e.target)) {
                closeMenu();
            }
        });
    }

    if (prodToggle && prodSub) {
        prodToggle.addEventListener('click', function(e){
            e.stopPropagation();
            e.preventDefault();
            var isHidden = prodSub.classList.toggle('hidden');
            var icon = prodToggle.querySelector('.fa-chevron-down');
            if(icon){
                icon.style.transform = isHidden ? 'rotate(0deg)' : 'rotate(180deg)';
            }
        });
    }

    var header = document.getElementById('header');
    if(header){
        window.addEventListener('scroll', function(){
            header.classList.toggle('scrolled', window.scrollY > 30);
        }, {passive: true});
    }
})();
</script>
