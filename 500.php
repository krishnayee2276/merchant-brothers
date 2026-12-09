<?php
$current_page = '500';
$page_title   = '500 Server Error';
$page_desc    = 'An unexpected system error occurred. Our engineering team has been notified.';

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

http_response_code(500);

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

<main class="pt-32 pb-24 bg-gray-50 min-h-[70vh] flex items-center justify-center font-sans">
    <div class="container mx-auto px-5 text-center max-w-2xl">
        <div class="w-24 h-24 rounded-3xl bg-amber-100 border border-amber-200 text-amber-700 flex items-center justify-center mx-auto mb-6 shadow-xl">
            <i class="fa-solid fa-triangle-exclamation text-4xl"></i>
        </div>
        <span class="inline-block px-4 py-1.5 rounded-full bg-amber-100 text-amber-800 text-xs font-subheading uppercase tracking-widest mb-4 font-bold">
            Error 500
        </span>
        <h1 class="text-3xl sm:text-4xl font-heading font-extrabold text-brand-dark mb-4">
            System Error Occurred
        </h1>
        <p class="text-gray-600 mb-8 leading-relaxed font-body text-base max-w-md mx-auto">
            An unexpected error occurred while processing your request. Our technical team has logged the event.
        </p>

        <a href="/merchant-brothers/index.php"
           class="btn-primary inline-flex items-center gap-2 bg-brand-dark text-white px-8 py-3.5 rounded-2xl font-btn font-bold text-sm hover:bg-brand-medium transition-all shadow-lg">
            <i class="fa-solid fa-house text-xs"></i>
            <span>Return to Homepage</span>
        </a>
    </div>
</main>

<?php require_once __DIR__ . '/components/footer.php'; ?>
