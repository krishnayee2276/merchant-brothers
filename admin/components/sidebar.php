<?php
/**
 * Admin Layout – Sidebar Navigation & Top Bar Notification Center
 * $active_nav must be set in each page (e.g., 'dashboard', 'categories', etc.)
 */
require_once dirname(__DIR__) . '/includes/notifications.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

$active_nav = $active_nav ?? '';
$admin      = current_admin();

// Fetch genuine unread counts & recent notifications from database
$unreadInq         = 0;
$unreadMsg         = 0;
$unreadNotifCount  = 0;
$topNotifications  = [];

try {
    $pdoNav            = getPDO();
    $unreadInq         = (int) $pdoNav->query('SELECT COUNT(*) FROM inquiries WHERE is_read = 0')->fetchColumn();
    $unreadMsg         = (int) $pdoNav->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
    $unreadNotifCount  = get_unread_notifications_count($pdoNav);
    $topNotifications  = get_recent_notifications($pdoNav, 8);
} catch (\Throwable $e) {
    // Keep counts at 0 gracefully if DB error occurs
}

$logoDisk = dirname(__DIR__, 2) . '/assets/images/merchant-brothers-exact-current-logo-white-transparent.png';
$logoVer  = file_exists($logoDisk) ? filemtime($logoDisk) : time();
$brandLogoSrc = '/merchant-brothers/assets/images/merchant-brothers-exact-current-logo-white-transparent.png?v=' . $logoVer;

$shieldDisk = dirname(__DIR__, 2) . '/assets/images/merchant-brothers-shield-white-transparent.png';
$shieldVer  = file_exists($shieldDisk) ? filemtime($shieldDisk) : $logoVer;
$shieldLogoSrc = '/merchant-brothers/assets/images/merchant-brothers-shield-white-transparent.png?v=' . $shieldVer;

$nav_items = [
    ['key' => 'dashboard',     'href' => '/merchant-brothers/admin/dashboard.php',       'icon' => 'fa-gauge-high',         'label' => 'Dashboard'],
    ['key' => 'categories',    'href' => '/merchant-brothers/admin/categories/',          'icon' => 'fa-layer-group',        'label' => 'Categories'],
    ['key' => 'subcategories', 'href' => '/merchant-brothers/admin/subcategories/',       'icon' => 'fa-sitemap',            'label' => 'Sub-Categories'],
    ['key' => 'products',      'href' => '/merchant-brothers/admin/products/',            'icon' => 'fa-boxes-stacked',      'label' => 'Products'],
    ['key' => 'inquiries',     'href' => '/merchant-brothers/admin/inquiries/',           'icon' => 'fa-envelope-open-text', 'label' => 'Inquiries'],
    ['key' => 'contact',       'href' => '/merchant-brothers/admin/contact/',             'icon' => 'fa-comments',           'label' => 'Messages'],
    ['key' => 'notifications', 'href' => '/merchant-brothers/admin/notifications/',       'icon' => 'fa-bell',               'label' => 'Notifications'],
    ['key' => 'settings',      'href' => '/merchant-brothers/admin/settings/',            'icon' => 'fa-gear',               'label' => 'Settings'],
];
?>

<!-- ── Mobile overlay ──────────────────────────────────── -->
<div id="mobile-overlay"></div>

<!-- ═══════════════════════════════════════════════════════
     SIDEBAR
     ═══════════════════════════════════════════════════════ -->
<aside id="sidebar"
       class="bg-brand-dark text-white flex flex-col overflow-y-auto shrink-0 z-50">

    <!-- Official Merchant Brothers Brand Logo -->
    <a href="/merchant-brothers/admin/dashboard.php"
       class="sidebar-brand-link flex items-center justify-center px-5 py-4 border-b border-white/10 min-h-[88px] hover:bg-white/5 transition-colors"
       title="Merchant Brothers Admin Dashboard">
        <img src="<?= e($brandLogoSrc) ?>"
             alt="Merchant Brothers Industrial Solutions"
             width="884"
             height="327"
             class="sidebar-logo-full w-full max-w-[210px] h-auto object-contain block mx-auto">
        <img src="<?= e($shieldLogoSrc) ?>"
             alt="Merchant Brothers"
             width="336"
             height="336"
             class="sidebar-logo-mini w-10 h-10 object-contain mx-auto">
    </a>

    <!-- Navigation -->
    <nav class="flex-1 px-3 py-4 space-y-1">
        <?php foreach ($nav_items as $item): ?>
            <?php
                $isActive = ($active_nav === $item['key']);
                $cls = $isActive
                    ? 'bg-white/15 text-white'
                    : 'text-white/75 hover:bg-white/10 hover:text-white';
            ?>
            <a href="<?= $item['href'] ?>"
               class="sidebar-nav-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all <?= $cls ?>">
                <i class="fa-solid <?= $item['icon'] ?> text-base sidebar-icon w-5 text-center"></i>
                <span class="nav-label text-sm font-medium"><?= $item['label'] ?></span>
                <?php if ($item['key'] === 'inquiries' && $unreadInq > 0): ?>
                    <span class="ml-auto nav-label bg-brand-yellow text-brand-dark text-[10px] font-bold px-2 py-0.5 rounded-full">
                        <?= $unreadInq ?>
                    </span>
                <?php elseif ($item['key'] === 'contact' && $unreadMsg > 0): ?>
                    <span class="ml-auto nav-label bg-amber-400 text-brand-dark text-[10px] font-bold px-2 py-0.5 rounded-full">
                        <?= $unreadMsg ?>
                    </span>
                <?php elseif ($item['key'] === 'notifications' && $unreadNotifCount > 0): ?>
                    <span id="sidebar-notif-badge" class="ml-auto nav-label bg-red-500 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                        <?= $unreadNotifCount ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- View Site link -->
    <div class="px-3 pb-2">
        <a href="/merchant-brothers/index.php" target="_blank"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-white/60 hover:text-white hover:bg-white/10 transition-all text-sm">
            <i class="fa-solid fa-arrow-up-right-from-square sidebar-icon w-5 text-center text-base"></i>
            <span class="nav-label">View Website</span>
        </a>
    </div>

    <!-- Admin user -->
    <div class="border-t border-white/10 px-4 py-4 flex items-center gap-3">
        <div class="w-8 h-8 bg-brand-medium rounded-full flex items-center justify-center shrink-0 text-sm font-bold">
            <?= e(strtoupper(substr($admin['name'] ?? 'A', 0, 1))) ?>
        </div>
        <div class="nav-label min-w-0 flex-1">
            <p class="text-sm font-semibold truncate"><?= e($admin['name'] ?? 'Admin') ?></p>
            <p class="text-[11px] text-white/55 truncate"><?= e($admin['email'] ?? '') ?></p>
        </div>
        <a href="/merchant-brothers/admin/logout.php"
           class="nav-label text-white/60 hover:text-brand-yellow transition-colors shrink-0"
           title="Logout">
            <i class="fa-solid fa-right-from-bracket text-sm"></i>
        </a>
    </div>

</aside>

<!-- ═══════════════════════════════════════════════════════
     MAIN CONTENT WRAPPER
     ═══════════════════════════════════════════════════════ -->
<div id="main-content" class="flex-1 flex flex-col min-h-screen overflow-x-hidden">

    <!-- Top Bar -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 flex items-center gap-3 sm:gap-4 px-4 sm:px-6 py-3">

        <!-- Sidebar toggle (desktop) -->
        <button id="sidebar-toggle"
                type="button"
                aria-label="Toggle Sidebar"
                class="hidden md:flex w-9 h-9 items-center justify-center rounded-lg hover:bg-gray-100 transition text-gray-500">
            <i class="fa-solid fa-bars text-base"></i>
        </button>

        <!-- Mobile menu toggle -->
        <button id="mobile-menu-btn"
                type="button"
                aria-label="Open Navigation Menu"
                class="md:hidden w-9 h-9 flex items-center justify-center rounded-lg hover:bg-gray-100 transition text-gray-500">
            <i class="fa-solid fa-bars text-base"></i>
        </button>

        <!-- Mobile compact title / Page title -->
        <h1 class="text-base font-semibold text-gray-800 flex-1 truncate">
            <?= e($page_title ?? 'Dashboard') ?>
        </h1>

        <!-- Top-bar Notifications Dropdown & Logout -->
        <div class="flex items-center gap-3 sm:gap-4 shrink-0">
            <div class="relative" id="notif-wrapper">
                <button id="notif-bell-btn"
                        type="button"
                        aria-label="Notifications"
                        aria-expanded="false"
                        aria-controls="notif-dropdown"
                        class="relative w-9 h-9 flex items-center justify-center rounded-lg text-gray-500 hover:text-brand-dark hover:bg-gray-100 transition">
                    <i class="fa-solid fa-bell text-lg"></i>
                    <span id="notif-badge"
                          class="<?= $unreadNotifCount > 0 ? '' : 'hidden ' ?>absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 bg-red-500 rounded-full text-white text-[10px] font-bold flex items-center justify-center">
                        <?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount ?>
                    </span>
                </button>

                <!-- Notification Dropdown Panel -->
                <div id="notif-dropdown"
                     class="hidden absolute right-0 mt-2 w-[calc(100vw-2rem)] sm:w-96 bg-white rounded-2xl shadow-xl border border-gray-200 overflow-hidden z-50">
                    <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                        <div class="flex items-center gap-2">
                            <span class="text-sm font-bold text-gray-800">Notifications</span>
                            <?php if ($unreadNotifCount > 0): ?>
                            <span id="notif-dropdown-count" class="bg-red-100 text-red-700 text-[10px] font-bold px-2 py-0.5 rounded-full">
                                <?= $unreadNotifCount ?> unread
                            </span>
                            <?php endif; ?>
                        </div>
                        <?php if ($unreadNotifCount > 0): ?>
                        <button type="button"
                                id="notif-mark-all-btn"
                                data-csrf="<?= e(csrf_token()) ?>"
                                class="text-xs font-semibold text-brand-medium hover:text-brand-dark hover:underline">
                            Mark all read
                        </button>
                        <?php endif; ?>
                    </div>

                    <div id="notif-list" class="max-h-80 overflow-y-auto divide-y divide-gray-100">
                        <?php if (!empty($topNotifications)): ?>
                            <?php foreach ($topNotifications as $n): ?>
                            <?php
                                $isUnread  = ((int) $n['is_read']) === 0;
                                $isInquiry = ($n['type'] === 'inquiry');
                                $openUrl   = '/merchant-brothers/admin/notifications/action.php?action=open&id=' . (int) $n['id'] . '&csrf=' . urlencode(csrf_token());
                            ?>
                            <div class="notif-item p-3.5 hover:bg-gray-50 transition-colors flex items-start gap-3 <?= $isUnread ? 'bg-amber-50/40' : '' ?>"
                                 data-notif-id="<?= (int) $n['id'] ?>">
                                <a href="<?= e($openUrl) ?>" class="flex items-start gap-3 flex-1 min-w-0">
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5 <?= $isInquiry ? 'bg-brand-yellow/20 text-brand-dark' : 'bg-blue-50 text-blue-600' ?>">
                                        <i class="fa-solid <?= $isInquiry ? 'fa-envelope-open-text' : 'fa-comments' ?> text-xs"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <?php if ($isUnread): ?>
                                            <span class="notif-dot w-2 h-2 rounded-full bg-brand-yellow shrink-0"></span>
                                            <?php endif; ?>
                                            <p class="text-xs font-semibold text-gray-800 truncate"><?= e($n['title']) ?></p>
                                        </div>
                                        <p class="text-[11px] text-gray-500 mt-0.5 truncate"><?= e($n['message']) ?></p>
                                        <p class="text-[10px] text-gray-400 mt-1"><?= e(fmt_date($n['created_at'])) ?></p>
                                    </div>
                                </a>
                                <?php if ($isUnread): ?>
                                <button type="button"
                                        class="notif-mark-one-btn text-[11px] text-brand-medium hover:text-brand-dark font-semibold shrink-0 px-2 py-1 rounded hover:bg-gray-100"
                                        data-id="<?= (int) $n['id'] ?>"
                                        data-csrf="<?= e(csrf_token()) ?>"
                                        title="Mark as read">
                                    <i class="fa-solid fa-check"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="px-5 py-10 text-center text-gray-400">
                                <i class="fa-regular fa-bell text-2xl mb-2 block opacity-40"></i>
                                <p class="text-xs font-semibold text-gray-600">No notifications yet</p>
                                <p class="text-[11px] text-gray-400 mt-1">New inquiries and contact messages will appear here.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="px-4 py-2.5 border-t border-gray-100 bg-gray-50/70 text-center">
                        <a href="/merchant-brothers/admin/notifications/"
                           class="text-xs font-semibold text-brand-dark hover:text-brand-medium">
                            View All Notifications &rarr;
                        </a>
                    </div>
                </div>
            </div>

            <a href="/merchant-brothers/admin/logout.php"
               class="text-sm text-gray-500 hover:text-red-600 transition flex items-center gap-1.5">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span class="hidden sm:inline">Logout</span>
            </a>
        </div>
    </header>

    <!-- Page content starts here — closed in footer.php -->
    <main class="flex-1 p-4 sm:p-6">
