<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Notifications';
$active_nav = 'notifications';

ensure_notifications_table($pdo);

$filter      = ($_GET['filter'] ?? 'all') === 'unread' ? 'unread' : 'all';
$perPage     = 15;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$where       = $filter === 'unread' ? 'WHERE is_read = 0' : '';

$total      = (int) $pdo->query("SELECT COUNT(*) FROM admin_notifications $where")->fetchColumn();
$unreadTotal = get_unread_notifications_count($pdo);
$pag        = paginate($total, $perPage, $currentPage);

$stmt = $pdo->prepare(
    "SELECT id, type, reference_id, title, message, is_read, created_at
     FROM admin_notifications $where
     ORDER BY is_read ASC, created_at DESC, id DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$stmt->execute();
$notifications = $stmt->fetchAll();

$baseUrl = '/merchant-brothers/admin/notifications/?filter=' . urlencode($filter);

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<div id="flash-message"><?= render_flash() ?></div>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Notifications</h2>
        <p class="text-sm text-gray-500 mt-1">
            <?= $total ?> total notification<?= $total === 1 ? '' : 's' ?>
            <?php if ($unreadTotal > 0): ?>
                &bull; <span class="font-semibold text-brand-dark"><?= $unreadTotal ?> unread</span>
            <?php endif; ?>
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex bg-white border border-gray-200 rounded-xl p-1 text-xs font-semibold">
            <a href="/merchant-brothers/admin/notifications/?filter=all"
               class="px-3 py-1.5 rounded-lg transition-colors <?= $filter === 'all' ? 'bg-brand-dark text-white' : 'text-gray-600 hover:bg-gray-50' ?>">
                All
            </a>
            <a href="/merchant-brothers/admin/notifications/?filter=unread"
               class="px-3 py-1.5 rounded-lg transition-colors <?= $filter === 'unread' ? 'bg-brand-dark text-white' : 'text-gray-600 hover:bg-gray-50' ?>">
                Unread (<?= $unreadTotal ?>)
            </a>
        </div>

        <?php if ($unreadTotal > 0): ?>
        <form method="POST" action="/merchant-brothers/admin/notifications/action.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit"
                    class="inline-flex items-center gap-2 bg-brand-dark text-white px-4 py-2 rounded-xl text-xs font-semibold hover:bg-brand-medium transition-colors shadow-sm">
                <i class="fa-solid fa-check-double"></i>
                <span>Mark All Read</span>
            </button>
        </form>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <?php if (!empty($notifications)): ?>
    <div class="divide-y divide-gray-100">
        <?php foreach ($notifications as $n): ?>
        <?php
            $isUnread = ((int) $n['is_read']) === 0;
            $isInquiry = ($n['type'] === 'inquiry');
            $openUrl = '/merchant-brothers/admin/notifications/action.php?action=open&id=' . (int) $n['id'] . '&csrf=' . urlencode(csrf_token());
            $readUrl = '/merchant-brothers/admin/notifications/action.php?action=mark_read&id=' . (int) $n['id'] . '&csrf=' . urlencode(csrf_token());
            $delUrl  = '/merchant-brothers/admin/notifications/action.php?action=delete&id=' . (int) $n['id'] . '&csrf=' . urlencode(csrf_token());
        ?>
        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:bg-gray-50/70 transition-colors <?= $isUnread ? 'bg-amber-50/40' : '' ?>">
            <a href="<?= e($openUrl) ?>" class="flex items-start gap-4 flex-1 min-w-0 group">
                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 <?= $isInquiry ? 'bg-brand-yellow/20 text-brand-dark' : 'bg-blue-50 text-blue-600' ?>">
                    <i class="fa-solid <?= $isInquiry ? 'fa-envelope-open-text' : 'fa-comments' ?> text-sm"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <?php if ($isUnread): ?>
                        <span class="w-2 h-2 rounded-full bg-brand-yellow shrink-0" title="Unread"></span>
                        <?php endif; ?>
                        <p class="text-sm font-semibold text-gray-800 group-hover:text-brand-dark truncate">
                            <?= e($n['title']) ?>
                        </p>
                        <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full <?= $isInquiry ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700' ?>">
                            <?= $isInquiry ? 'RFQ Inquiry' : 'Contact' ?>
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1 truncate"><?= e($n['message']) ?></p>
                    <p class="text-[11px] text-gray-400 mt-1.5">
                        <i class="fa-regular fa-clock mr-1"></i><?= e(fmt_date($n['created_at'])) ?>
                    </p>
                </div>
            </a>

            <div class="flex items-center gap-2 shrink-0 self-end sm:self-center">
                <a href="<?= e($openUrl) ?>"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-dark/10 text-brand-dark hover:bg-brand-dark hover:text-white transition-colors">
                    Open
                </a>
                <?php if ($isUnread): ?>
                <a href="<?= e($readUrl) ?>"
                   class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-gray-200 transition-colors">
                    Mark Read
                </a>
                <?php endif; ?>
                <a href="<?= e($delUrl) ?>"
                   data-confirm-title="Remove Notification?"
                   data-confirm-message="Are you sure you want to remove &quot;<?= e($n['title']) ?>&quot;? This action cannot be undone."
                   data-confirm-label="Remove Notification"
                   class="btn-delete w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-colors"
                   title="Remove notification">
                    <i class="fa-solid fa-trash text-xs"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if ($pag['total_pages'] > 1): ?>
    <div class="px-6 py-4 border-t border-gray-100">
        <?= render_pagination($pag, $baseUrl) ?>
    </div>
    <?php endif; ?>
    <?php else: ?>
    <div class="px-6 py-16 text-center text-gray-400">
        <div class="w-14 h-14 bg-gray-100 rounded-2xl flex items-center justify-center mx-auto mb-4 text-gray-300">
            <i class="fa-regular fa-bell text-2xl"></i>
        </div>
        <p class="text-sm font-semibold text-gray-600">
            <?= $filter === 'unread' ? 'No unread notifications' : 'No notifications yet' ?>
        </p>
        <p class="text-xs text-gray-400 mt-1 max-w-sm mx-auto">
            New notifications appear here automatically when customers submit RFQ inquiries or contact messages.
        </p>
    </div>
    <?php endif; ?>
</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
