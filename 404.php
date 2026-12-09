<?php
$current_page = '404';
$page_title   = '404 Page Not Found';
$page_desc    = 'The requested page or industrial component could not be found on Merchant Brothers.';

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

http_response_code(404);

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="pt-32 pb-24 bg-gray-50 min-h-[70vh] flex items-center justify-center font-sans">
    <div class="container mx-auto px-5 text-center max-w-2xl">
        <div class="w-24 h-24 rounded-3xl bg-brand-yellow/15 border border-brand-yellow/30 text-brand-dark flex items-center justify-center mx-auto mb-6 shadow-xl">
            <i class="fa-solid fa-compass-drafting text-4xl text-brand-dark"></i>
        </div>
        <span class="inline-block px-4 py-1.5 rounded-full bg-brand-dark text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-4 font-bold">
            Error 404
        </span>
        <h1 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-4">
            Page or Part Not Found
        </h1>
        <p class="text-gray-600 mb-8 leading-relaxed font-body text-base max-w-md mx-auto">
            The requested page or industrial component link may have been moved, renamed, or is temporarily unavailable.
        </p>

        <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
            <a href="/merchant-brothers/index.php"
               class="btn-primary w-full sm:w-auto bg-brand-dark text-white px-8 py-3.5 rounded-2xl font-btn font-bold text-sm hover:bg-brand-medium transition-all shadow-lg flex items-center justify-center gap-2">
                <i class="fa-solid fa-house text-xs"></i>
                <span>Return to Homepage</span>
            </a>
            <a href="/merchant-brothers/products.php"
               class="btn-primary w-full sm:w-auto bg-brand-yellow text-brand-dark px-8 py-3.5 rounded-2xl font-btn font-bold text-sm hover:bg-white transition-all shadow-md flex items-center justify-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-xs"></i>
                <span>Browse Product Catalog</span>
            </a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
