<?php
$current_page = '403';
$page_title   = '403 Access Forbidden';
$page_desc    = 'Access to this resource on Merchant Brothers is restricted.';

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

http_response_code(403);

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="pt-32 pb-24 bg-gray-50 min-h-[70vh] flex items-center justify-center font-sans">
    <div class="container mx-auto px-5 text-center max-w-2xl">
        <div class="w-24 h-24 rounded-3xl bg-red-100 border border-red-200 text-red-600 flex items-center justify-center mx-auto mb-6 shadow-xl">
            <i class="fa-solid fa-lock text-4xl"></i>
        </div>
        <span class="inline-block px-4 py-1.5 rounded-full bg-red-100 text-red-700 text-xs font-subheading uppercase tracking-widest mb-4 font-bold">
            Error 403
        </span>
        <h1 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-4">
            Access Restricted
        </h1>
        <p class="text-gray-600 mb-8 leading-relaxed font-body text-base max-w-md mx-auto">
            You do not have permission to access the requested resource.
        </p>

        <a href="/merchant-brothers/index.php"
           class="btn-primary inline-flex items-center gap-2 bg-brand-dark text-white px-8 py-3.5 rounded-2xl font-btn font-bold text-sm hover:bg-brand-medium transition-all shadow-lg">
            <i class="fa-solid fa-house text-xs"></i>
            <span>Return to Homepage</span>
        </a>
    </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
