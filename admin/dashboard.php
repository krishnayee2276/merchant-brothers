<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/notifications.php';

admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Dashboard';
$active_nav = 'dashboard';

ensure_notifications_table($pdo);

// ── Genuine Database Statistics ───────────────────────────
$totalProducts       = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$activeProducts      = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
$inactiveProducts    = (int) $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'inactive'")->fetchColumn();

$totalCategories     = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
$activeCategories    = (int) $pdo->query("SELECT COUNT(*) FROM categories WHERE status = 'active'")->fetchColumn();

$totalSubCategories  = (int) $pdo->query('SELECT COUNT(*) FROM sub_categories')->fetchColumn();
$activeSubCategories = (int) $pdo->query("SELECT COUNT(*) FROM sub_categories WHERE status = 'active'")->fetchColumn();

$totalInquiries      = (int) $pdo->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
$unreadInquiries     = (int) $pdo->query('SELECT COUNT(*) FROM inquiries WHERE is_read = 0')->fetchColumn();
$pendingInquiries    = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'pending'")->fetchColumn();
$completedInquiries  = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'completed'")->fetchColumn();

$totalMessages       = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn();
$unreadMessages      = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
$pendingMessages     = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE reply_status = 'pending'")->fetchColumn();
$repliedMessages     = (int) $pdo->query("SELECT COUNT(*) FROM contact_messages WHERE reply_status = 'replied'")->fetchColumn();

$totalNotifications  = (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications')->fetchColumn();
$unreadNotifications = (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications WHERE is_read = 0')->fetchColumn();

// ── Recent Inquiries (with optional search/filter) ────────
$inqSearch = trim($_GET['inq_q'] ?? '');
$inqStatus = trim($_GET['inq_status'] ?? 'all');
$inqWhere  = [];
$inqParams = [];

if ($inqSearch !== '') {
    $inqWhere[] = '(full_name LIKE ? OR company LIKE ? OR email LIKE ? OR product_name LIKE ? OR parts LIKE ?)';
    $like = '%' . $inqSearch . '%';
    array_push($inqParams, $like, $like, $like, $like, $like);
}
if ($inqStatus === 'unread') {
    $inqWhere[] = 'is_read = 0';
} elseif ($inqStatus === 'pending') {
    $inqWhere[] = "status = 'pending'";
} elseif ($inqStatus === 'completed') {
    $inqWhere[] = "status = 'completed'";
}

$inqSqlWhere = $inqWhere ? 'WHERE ' . implode(' AND ', $inqWhere) : '';
$inqStmt = $pdo->prepare(
    "SELECT id, full_name, company, email, product_name, parts, quantity, status, is_read, created_at
     FROM inquiries $inqSqlWhere
     ORDER BY is_read ASC, created_at DESC, id DESC
     LIMIT 8"
);
$inqStmt->execute($inqParams);
$recentInquiries = $inqStmt->fetchAll();

// ── Recent Contact Messages ───────────────────────────────
$recentMessages = $pdo->query(
    'SELECT id, full_name, company, email, subject, reply_status, is_read, created_at
     FROM contact_messages
     ORDER BY is_read ASC, created_at DESC, id DESC
     LIMIT 8'
)->fetchAll();

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/sidebar.php';
?>

<!-- Flash message -->
<div id="flash-message"><?= render_flash() ?></div>

<!-- Page heading + Primary Quick Actions -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Admin Dashboard</h2>
        <p class="text-sm text-gray-500 mt-1">
            Welcome back, <span class="font-semibold text-gray-700"><?= e(current_admin()['name'] ?? 'Admin') ?></span>. Live overview of Merchant Brothers catalog and customer communications.
        </p>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="/merchant-brothers/admin/products/create.php"
           class="inline-flex items-center gap-2 bg-brand-dark text-white px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm hover:bg-brand-medium transition-colors shadow-sm">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Add Product</span>
        </a>
        <a href="/merchant-brothers/admin/inquiries/"
           class="inline-flex items-center gap-2 bg-brand-yellow text-brand-dark px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm hover:opacity-90 transition-opacity shadow-sm">
            <i class="fa-solid fa-envelope-open-text text-xs"></i>
            <span>View Inquiries</span>
        </a>
        <a href="/merchant-brothers/admin/contact/"
           class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-700 px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm hover:bg-gray-50 transition-colors">
            <i class="fa-solid fa-comments text-xs text-brand-medium"></i>
            <span>View Messages</span>
        </a>
    </div>
</div>

<!-- ── Database-Driven Statistics Cards ──────────────────── -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5 mb-7">

    <!-- Total Products (Active / Inactive) -->
    <div class="stat-card bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 bg-brand-dark/10 rounded-xl flex items-center justify-center">
                    <i class="fa-solid fa-boxes-stacked text-brand-dark text-lg"></i>
                </div>
                <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-full">
                    <?= number_format($activeProducts) ?> Active
                </span>
            </div>
            <p class="text-3xl font-bold text-gray-800"><?= number_format($totalProducts) ?></p>
            <p class="text-sm font-medium text-gray-600 mt-1">Total Products</p>
            <p class="text-xs text-gray-400 mt-1">
                <?= number_format($activeProducts) ?> active &bull; <?= number_format($inactiveProducts) ?> inactive
            </p>
        </div>
        <a href="/merchant-brothers/admin/products/" class="text-xs text-brand-medium font-semibold mt-4 inline-flex items-center gap-1 hover:underline">
            <span>Manage Products</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>

    <!-- Total Categories -->
    <div class="stat-card bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 bg-brand-medium/10 rounded-xl flex items-center justify-center">
                    <i class="fa-solid fa-layer-group text-brand-medium text-lg"></i>
                </div>
                <span class="text-xs font-semibold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-full">
                    <?= number_format($activeCategories) ?> Active
                </span>
            </div>
            <p class="text-3xl font-bold text-gray-800"><?= number_format($totalCategories) ?></p>
            <p class="text-sm font-medium text-gray-600 mt-1">Total Categories</p>
            <p class="text-xs text-gray-400 mt-1">Primary catalog groups in database</p>
        </div>
        <a href="/merchant-brothers/admin/categories/" class="text-xs text-brand-medium font-semibold mt-4 inline-flex items-center gap-1 hover:underline">
            <span>Manage Categories</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>

    <!-- Total Sub-Categories -->
    <div class="stat-card bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 bg-teal-50 rounded-xl flex items-center justify-center">
                    <i class="fa-solid fa-sitemap text-teal-700 text-lg"></i>
                </div>
                <span class="text-xs font-semibold text-teal-700 bg-teal-50 px-2.5 py-1 rounded-full">
                    <?= number_format($activeSubCategories) ?> Active
                </span>
            </div>
            <p class="text-3xl font-bold text-gray-800"><?= number_format($totalSubCategories) ?></p>
            <p class="text-sm font-medium text-gray-600 mt-1">Total Sub-Categories</p>
            <p class="text-xs text-gray-400 mt-1">Structured under parent categories</p>
        </div>
        <a href="/merchant-brothers/admin/subcategories/" class="text-xs text-brand-medium font-semibold mt-4 inline-flex items-center gap-1 hover:underline">
            <span>Manage Sub-Categories</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>

    <!-- Total RFQ Inquiries -->
    <div class="stat-card bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 bg-brand-yellow/20 rounded-xl flex items-center justify-center">
                    <i class="fa-solid fa-envelope-open-text text-brand-dark text-lg"></i>
                </div>
                <?php if ($unreadInquiries > 0): ?>
                <span class="text-xs font-semibold text-red-700 bg-red-50 px-2.5 py-1 rounded-full">
                    <?= number_format($unreadInquiries) ?> Unread
                </span>
                <?php else: ?>
                <span class="text-xs font-semibold text-gray-600 bg-gray-100 px-2.5 py-1 rounded-full">
                    0 Unread
                </span>
                <?php endif; ?>
            </div>
            <p class="text-3xl font-bold text-gray-800"><?= number_format($totalInquiries) ?></p>
            <p class="text-sm font-medium text-gray-600 mt-1">Total RFQ Inquiries</p>
            <p class="text-xs text-gray-400 mt-1">
                <?= number_format($pendingInquiries) ?> pending &bull; <?= number_format($completedInquiries) ?> completed
            </p>
        </div>
        <a href="/merchant-brothers/admin/inquiries/" class="text-xs text-brand-medium font-semibold mt-4 inline-flex items-center gap-1 hover:underline">
            <span>View Inquiries</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>

    <!-- Contact Messages -->
    <div class="stat-card bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 bg-blue-50 rounded-xl flex items-center justify-center">
                    <i class="fa-solid fa-comments text-blue-600 text-lg"></i>
                </div>
                <?php if ($unreadMessages > 0): ?>
                <span class="text-xs font-semibold text-red-700 bg-red-50 px-2.5 py-1 rounded-full">
                    <?= number_format($unreadMessages) ?> Unread
                </span>
                <?php else: ?>
                <span class="text-xs font-semibold text-gray-600 bg-gray-100 px-2.5 py-1 rounded-full">
                    0 Unread
                </span>
                <?php endif; ?>
            </div>
            <p class="text-3xl font-bold text-gray-800"><?= number_format($totalMessages) ?></p>
            <p class="text-sm font-medium text-gray-600 mt-1">Contact Messages</p>
            <p class="text-xs text-gray-400 mt-1">
                <?= number_format($pendingMessages) ?> pending reply &bull; <?= number_format($repliedMessages) ?> replied
            </p>
        </div>
        <a href="/merchant-brothers/admin/contact/" class="text-xs text-brand-medium font-semibold mt-4 inline-flex items-center gap-1 hover:underline">
            <span>View Messages</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>

    <!-- Genuine Notifications -->
    <div class="stat-card bg-white rounded-2xl p-6 shadow-sm border border-gray-100 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-4">
                <div class="w-11 h-11 bg-amber-50 rounded-xl flex items-center justify-center">
                    <i class="fa-solid fa-bell text-amber-600 text-lg"></i>
                </div>
                <?php if ($unreadNotifications > 0): ?>
                <span class="text-xs font-semibold text-red-700 bg-red-50 px-2.5 py-1 rounded-full">
                    <?= number_format($unreadNotifications) ?> New
                </span>
                <?php else: ?>
                <span class="text-xs font-semibold text-gray-600 bg-gray-100 px-2.5 py-1 rounded-full">
                    All Read
                </span>
                <?php endif; ?>
            </div>
            <p class="text-3xl font-bold text-gray-800"><?= number_format($unreadNotifications) ?></p>
            <p class="text-sm font-medium text-gray-600 mt-1">Unread Notifications</p>
            <p class="text-xs text-gray-400 mt-1"><?= number_format($totalNotifications) ?> total logged alerts</p>
        </div>
        <a href="/merchant-brothers/admin/notifications/" class="text-xs text-brand-medium font-semibold mt-4 inline-flex items-center gap-1 hover:underline">
            <span>Open Notifications</span>
            <i class="fa-solid fa-arrow-right text-[10px]"></i>
        </a>
    </div>

</div><!-- /stats grid -->

<!-- ── Genuine Status Summary ────────────────────────────── -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6 mb-7">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <div>
            <h3 class="font-bold text-gray-800 text-base">Inquiry &amp; Message Status Summary</h3>
            <p class="text-xs text-gray-500">Live counts reflecting actual database records.</p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            <a href="/merchant-brothers/admin/inquiries/?filter=unread" class="px-3 py-1 rounded-lg bg-red-50 text-red-700 font-semibold hover:bg-red-100 transition-colors">
                Unread RFQs: <?= number_format($unreadInquiries) ?>
            </a>
            <a href="/merchant-brothers/admin/contact/?filter=unread" class="px-3 py-1 rounded-lg bg-amber-50 text-amber-800 font-semibold hover:bg-amber-100 transition-colors">
                Unread Messages: <?= number_format($unreadMessages) ?>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <a href="/merchant-brothers/admin/inquiries/?filter=pending" class="p-4 rounded-xl bg-gray-50 border border-gray-100 hover:border-brand-medium/40 transition-colors">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">RFQs Pending</p>
            <p class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($pendingInquiries) ?></p>
        </a>
        <a href="/merchant-brothers/admin/inquiries/?filter=completed" class="p-4 rounded-xl bg-gray-50 border border-gray-100 hover:border-brand-medium/40 transition-colors">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">RFQs Completed</p>
            <p class="text-2xl font-bold text-emerald-700 mt-1"><?= number_format($completedInquiries) ?></p>
        </a>
        <a href="/merchant-brothers/admin/contact/?filter=pending" class="p-4 rounded-xl bg-gray-50 border border-gray-100 hover:border-brand-medium/40 transition-colors">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Replies Pending</p>
            <p class="text-2xl font-bold text-gray-800 mt-1"><?= number_format($pendingMessages) ?></p>
        </a>
        <a href="/merchant-brothers/admin/contact/?filter=replied" class="p-4 rounded-xl bg-gray-50 border border-gray-100 hover:border-brand-medium/40 transition-colors">
            <p class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Messages Replied</p>
            <p class="text-2xl font-bold text-blue-700 mt-1"><?= number_format($repliedMessages) ?></p>
        </a>
    </div>
</div>

<!-- ── Recent Inquiries & Messages ───────────────────────── -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-7">

    <!-- Recent RFQ Inquiries -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 flex flex-col">
        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800">Recent RFQ Inquiries</h3>
                <p class="text-xs text-gray-400">Latest genuine quote requests</p>
            </div>
            <a href="/merchant-brothers/admin/inquiries/" class="text-xs text-brand-medium font-semibold hover:underline shrink-0">
                View All Inquiries &rarr;
            </a>
        </div>

        <!-- Inline Quick Search & Status Filter -->
        <div class="px-5 sm:px-6 py-3 bg-gray-50/70 border-b border-gray-100">
            <form method="GET" action="" class="flex flex-wrap items-center gap-2">
                <div class="relative flex-1 min-w-[160px]">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-xs"></i>
                    <input type="text"
                           name="inq_q"
                           value="<?= e($inqSearch) ?>"
                           placeholder="Filter by customer or product…"
                           class="w-full pl-8 pr-3 py-1.5 bg-white border border-gray-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-brand-medium">
                </div>
                <select name="inq_status"
                        onchange="this.form.submit()"
                        class="px-2.5 py-1.5 bg-white border border-gray-200 rounded-lg text-xs text-gray-700 focus:outline-none focus:ring-2 focus:ring-brand-medium">
                    <option value="all" <?= $inqStatus === 'all' ? 'selected' : '' ?>>All Statuses</option>
                    <option value="unread" <?= $inqStatus === 'unread' ? 'selected' : '' ?>>Unread Only</option>
                    <option value="pending" <?= $inqStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="completed" <?= $inqStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                </select>
                <button type="submit" class="px-3 py-1.5 bg-brand-dark text-white text-xs font-semibold rounded-lg hover:bg-brand-medium transition-colors">
                    Filter
                </button>
                <?php if ($inqSearch !== '' || $inqStatus !== 'all'): ?>
                <a href="/merchant-brothers/admin/dashboard.php" class="px-2.5 py-1.5 text-xs text-gray-500 hover:text-gray-800">
                    Reset
                </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="overflow-x-auto flex-1">
            <?php if (!empty($recentInquiries)): ?>
            <table class="w-full text-sm data-table">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] text-gray-400 uppercase tracking-wider bg-gray-50/40">
                        <th class="px-5 py-3 text-left font-semibold">Customer</th>
                        <th class="px-5 py-3 text-left font-semibold">Product / Part</th>
                        <th class="px-5 py-3 text-left font-semibold">Date</th>
                        <th class="px-5 py-3 text-right font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($recentInquiries as $inq): ?>
                    <?php $inqUnread = ((int) $inq['is_read']) === 0; ?>
                    <tr class="<?= $inqUnread ? 'bg-amber-50/40' : '' ?>">
                        <td class="px-5 py-3.5">
                            <a href="/merchant-brothers/admin/inquiries/view.php?id=<?= (int) $inq['id'] ?>" class="group block">
                                <div class="flex items-center gap-1.5">
                                    <?php if ($inqUnread): ?>
                                    <span class="w-2 h-2 rounded-full bg-red-500 shrink-0" title="Unread"></span>
                                    <?php endif; ?>
                                    <span class="text-gray-800 group-hover:text-brand-dark <?= $inqUnread ? 'font-bold' : 'font-medium' ?>">
                                        <?= e($inq['full_name']) ?>
                                    </span>
                                </div>
                                <p class="text-xs text-gray-400 truncate max-w-[180px]">
                                    <?= e($inq['company'] ?: $inq['email']) ?>
                                </p>
                            </a>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-700 font-medium max-w-[170px] truncate">
                            <a href="/merchant-brothers/admin/inquiries/view.php?id=<?= (int) $inq['id'] ?>" class="hover:text-brand-dark">
                                <?= e($inq['product_name'] ?: ($inq['parts'] ?: '—')) ?>
                            </a>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-400 whitespace-nowrap">
                            <?= e(fmt_date($inq['created_at'])) ?>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <?php if (($inq['status'] ?? 'pending') === 'completed'): ?>
                            <span class="bg-green-100 text-green-700 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">Completed</span>
                            <?php else: ?>
                            <span class="bg-yellow-100 text-yellow-800 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="px-6 py-12 text-center text-gray-400">
                <i class="fa-solid fa-inbox text-3xl mb-3 block opacity-30"></i>
                <p class="text-sm font-semibold text-gray-600">
                    <?= ($inqSearch !== '' || $inqStatus !== 'all') ? 'No matching RFQ inquiries' : 'No RFQ inquiries yet' ?>
                </p>
                <p class="text-xs text-gray-400 mt-1">
                    <?= ($inqSearch !== '' || $inqStatus !== 'all') ? 'Try clearing your filter criteria.' : 'Genuine customer quote requests submitted on the website will appear here.' ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Contact Messages -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 flex flex-col">
        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="font-bold text-gray-800">Recent Contact Messages</h3>
                <p class="text-xs text-gray-400">Latest genuine messages from Contact Us</p>
            </div>
            <a href="/merchant-brothers/admin/contact/" class="text-xs text-brand-medium font-semibold hover:underline shrink-0">
                View All Messages &rarr;
            </a>
        </div>

        <div class="overflow-x-auto flex-1">
            <?php if (!empty($recentMessages)): ?>
            <table class="w-full text-sm data-table">
                <thead>
                    <tr class="border-b border-gray-100 text-[11px] text-gray-400 uppercase tracking-wider bg-gray-50/40">
                        <th class="px-5 py-3 text-left font-semibold">Sender</th>
                        <th class="px-5 py-3 text-left font-semibold">Subject</th>
                        <th class="px-5 py-3 text-left font-semibold">Date</th>
                        <th class="px-5 py-3 text-right font-semibold">Reply</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($recentMessages as $msg): ?>
                    <?php $msgUnread = ((int) $msg['is_read']) === 0; ?>
                    <tr class="<?= $msgUnread ? 'bg-amber-50/40' : '' ?>">
                        <td class="px-5 py-3.5">
                            <a href="/merchant-brothers/admin/contact/view.php?id=<?= (int) $msg['id'] ?>" class="group block">
                                <div class="flex items-center gap-1.5">
                                    <?php if ($msgUnread): ?>
                                    <span class="w-2 h-2 rounded-full bg-red-500 shrink-0" title="Unread"></span>
                                    <?php endif; ?>
                                    <span class="text-gray-800 group-hover:text-brand-dark <?= $msgUnread ? 'font-bold' : 'font-medium' ?>">
                                        <?= e($msg['full_name']) ?>
                                    </span>
                                </div>
                                <p class="text-xs text-gray-400 truncate max-w-[180px]"><?= e($msg['email']) ?></p>
                            </a>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-700 font-medium max-w-[170px] truncate">
                            <a href="/merchant-brothers/admin/contact/view.php?id=<?= (int) $msg['id'] ?>" class="hover:text-brand-dark">
                                <?= e($msg['subject'] ?: 'General Inquiry') ?>
                            </a>
                        </td>
                        <td class="px-5 py-3.5 text-xs text-gray-400 whitespace-nowrap">
                            <?= e(fmt_date($msg['created_at'])) ?>
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap">
                            <?php if (($msg['reply_status'] ?? 'pending') === 'replied'): ?>
                            <span class="bg-blue-100 text-blue-700 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">Replied</span>
                            <?php else: ?>
                            <span class="bg-gray-100 text-gray-600 text-[11px] font-semibold px-2.5 py-0.5 rounded-full">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="px-6 py-12 text-center text-gray-400">
                <i class="fa-solid fa-comments text-3xl mb-3 block opacity-30"></i>
                <p class="text-sm font-semibold text-gray-600">No contact messages yet</p>
                <p class="text-xs text-gray-400 mt-1">Messages submitted through the Contact Us page will appear here.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div><!-- /recent activity -->

<!-- ── Quick Actions ─────────────────────────────────────── -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sm:p-6">
    <h3 class="font-bold text-gray-800 mb-4">Quick Actions</h3>
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <a href="/merchant-brothers/admin/products/create.php"
           class="flex flex-col items-center gap-2.5 p-4 bg-brand-dark/5 rounded-2xl hover:bg-brand-dark hover:text-white group transition-all text-center">
            <div class="w-11 h-11 bg-brand-dark group-hover:bg-white/20 rounded-xl flex items-center justify-center transition-all">
                <i class="fa-solid fa-plus text-white text-base"></i>
            </div>
            <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-white">Add Product</span>
        </a>
        <a href="/merchant-brothers/admin/categories/create.php"
           class="flex flex-col items-center gap-2.5 p-4 bg-brand-medium/10 rounded-2xl hover:bg-brand-medium hover:text-white group transition-all text-center">
            <div class="w-11 h-11 bg-brand-medium group-hover:bg-white/20 rounded-xl flex items-center justify-center transition-all">
                <i class="fa-solid fa-folder-plus text-white text-base"></i>
            </div>
            <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-white">Add Category</span>
        </a>
        <a href="/merchant-brothers/admin/inquiries/"
           class="flex flex-col items-center gap-2.5 p-4 bg-yellow-50 rounded-2xl hover:bg-brand-yellow group transition-all text-center">
            <div class="w-11 h-11 bg-brand-yellow group-hover:bg-white/30 rounded-xl flex items-center justify-center transition-all">
                <i class="fa-solid fa-envelope-open-text text-brand-dark text-base"></i>
            </div>
            <span class="text-xs sm:text-sm font-semibold text-gray-700">View Inquiries</span>
        </a>
        <a href="/merchant-brothers/admin/contact/"
           class="flex flex-col items-center gap-2.5 p-4 bg-blue-50 rounded-2xl hover:bg-blue-600 hover:text-white group transition-all text-center">
            <div class="w-11 h-11 bg-blue-600 group-hover:bg-white/20 rounded-xl flex items-center justify-center transition-all">
                <i class="fa-solid fa-comments text-white text-base"></i>
            </div>
            <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-white">View Messages</span>
        </a>
        <a href="/merchant-brothers/admin/notifications/"
           class="flex flex-col items-center gap-2.5 p-4 bg-amber-50 rounded-2xl hover:bg-amber-600 hover:text-white group transition-all text-center">
            <div class="w-11 h-11 bg-amber-500 group-hover:bg-white/20 rounded-xl flex items-center justify-center transition-all">
                <i class="fa-solid fa-bell text-white text-base"></i>
            </div>
            <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-white">Notifications</span>
        </a>
        <a href="/merchant-brothers/admin/settings/"
           class="flex flex-col items-center gap-2.5 p-4 bg-gray-100 rounded-2xl hover:bg-gray-800 hover:text-white group transition-all text-center">
            <div class="w-11 h-11 bg-gray-700 group-hover:bg-white/20 rounded-xl flex items-center justify-center transition-all">
                <i class="fa-solid fa-gear text-white text-base"></i>
            </div>
            <span class="text-xs sm:text-sm font-semibold text-gray-700 group-hover:text-white">Settings</span>
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/components/footer.php'; ?>
