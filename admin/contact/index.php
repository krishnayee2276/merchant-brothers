<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Contact Messages';
$active_nav = 'contact';

$search  = trim($_GET['search'] ?? '');
$filter  = $_GET['filter'] ?? 'all'; // all | unread | read | pending | replied
$perPage = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$conditions = [];
$params      = [];

if ($search !== '') {
    $conditions[] = '(full_name LIKE ? OR email LIKE ? OR company LIKE ? OR phone LIKE ? OR subject LIKE ? OR message LIKE ?)';
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%", "%$search%"]);
}

if ($filter === 'unread')  { $conditions[] = 'is_read = 0'; }
if ($filter === 'read')    { $conditions[] = 'is_read = 1'; }
if ($filter === 'pending') { $conditions[] = 'reply_status = "pending"'; }
if ($filter === 'replied') { $conditions[] = 'reply_status = "replied"'; }

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM contact_messages $where");
$totalStmt->execute($params);
$total = (int) $totalStmt->fetchColumn();
$pag   = paginate($total, $perPage, $currentPage);

$dataStmt = $pdo->prepare(
    "SELECT id, full_name, company, email, phone, subject, message, is_read, reply_status, created_at
     FROM contact_messages $where
     ORDER BY is_read ASC, created_at DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$dataStmt->execute($params);
$messages = $dataStmt->fetchAll();

$baseUrl = '/merchant-brothers/admin/contact/?search=' . urlencode($search) . '&filter=' . urlencode($filter);

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<div id="flash-message"><?= render_flash() ?></div>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Contact Messages</h2>
        <p class="text-sm text-gray-500 mt-1"><?= $total ?> message(s) found</p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" action="" class="flex flex-wrap gap-3 items-center">
        <div class="relative flex-1 min-w-[200px]">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="search" value="<?= e($search) ?>"
                   placeholder="Search by name, email, subject, message…"
                   class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-medium transition">
        </div>
        <!-- Status filter tabs -->
        <div class="flex flex-wrap gap-1 bg-gray-100 rounded-xl p-1 text-xs font-semibold">
            <?php 
            $tabs = [
                'all' => 'All',
                'unread' => 'Unread',
                'read' => 'Read',
                'pending' => 'Pending Reply',
                'replied' => 'Replied'
            ];
            foreach ($tabs as $val => $label): 
            ?>
            <a href="/merchant-brothers/admin/contact/?filter=<?= $val ?>&search=<?= urlencode($search) ?>"
               class="px-3 py-1.5 rounded-lg transition-colors <?= $filter === $val ? 'bg-white shadow-sm text-brand-dark' : 'text-gray-500 hover:text-gray-700' ?>">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="bg-brand-dark text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-brand-medium transition-colors">Search</button>
        <?php if ($search || $filter !== 'all'): ?>
        <a href="/merchant-brothers/admin/contact/" class="px-4 py-2.5 rounded-xl text-sm font-semibold border border-gray-200 text-gray-500 hover:bg-gray-50 transition-colors">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- Table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm data-table">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-xs text-gray-500 uppercase tracking-wider">
                    <th class="px-5 py-3 text-left">#</th>
                    <th class="px-5 py-3 text-left">Sender</th>
                    <th class="px-5 py-3 text-left">Subject / Snippet</th>
                    <th class="px-5 py-3 text-center">Read</th>
                    <th class="px-5 py-3 text-center">Reply Status</th>
                    <th class="px-5 py-3 text-left">Date</th>
                    <th class="px-5 py-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($messages as $i => $msg): ?>
                <tr class="<?= !$msg['is_read'] ? 'bg-amber-50/40' : '' ?>">
                    <td class="px-5 py-4 text-gray-400 text-xs"><?= $pag['offset'] + $i + 1 ?></td>
                    <td class="px-5 py-4">
                        <p class="font-semibold text-gray-800 <?= !$msg['is_read'] ? 'font-bold' : '' ?>">
                            <?= e($msg['full_name']) ?>
                        </p>
                        <p class="text-xs text-gray-500"><?= e($msg['email']) ?> <?= $msg['phone'] ? '• ' . e($msg['phone']) : '' ?></p>
                    </td>
                    <td class="px-5 py-4 max-w-xs">
                        <p class="font-bold text-gray-800 text-xs truncate"><?= e($msg['subject'] ?: 'General Inquiry') ?></p>
                        <p class="text-xs text-gray-500 truncate"><?= e($msg['message']) ?></p>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <?php if (!$msg['is_read']): ?>
                        <a href="/merchant-brothers/admin/contact/mark-read.php?id=<?= $msg['id'] ?>&csrf=<?= csrf_token() ?>" class="bg-red-100 text-red-700 text-[11px] font-bold px-2.5 py-1 rounded-full inline-block hover:bg-red-200" title="Click to mark Read">Unread</a>
                        <?php else: ?>
                        <span class="bg-gray-100 text-gray-600 text-[11px] font-semibold px-2.5 py-1 rounded-full">Read</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <?php if (($msg['reply_status'] ?? 'pending') === 'replied'): ?>
                        <a href="/merchant-brothers/admin/contact/toggle-reply.php?id=<?= $msg['id'] ?>&status=pending&csrf=<?= csrf_token() ?>" class="bg-blue-100 text-blue-700 hover:bg-blue-200 text-[11px] font-bold px-2.5 py-1 rounded-full inline-block transition-colors" title="Click to mark Pending">
                            Replied <i class="fa-solid fa-check text-[10px]"></i>
                        </a>
                        <?php else: ?>
                        <a href="/merchant-brothers/admin/contact/toggle-reply.php?id=<?= $msg['id'] ?>&status=replied&csrf=<?= csrf_token() ?>" class="bg-gray-200 text-gray-700 hover:bg-gray-300 text-[11px] font-bold px-2.5 py-1 rounded-full inline-block transition-colors" title="Click to mark Replied">
                            Pending <i class="fa-solid fa-clock text-[10px]"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-xs text-gray-400 whitespace-nowrap"><?= fmt_date($msg['created_at']) ?></td>
                    <td class="px-5 py-4">
                        <div class="flex items-center justify-center gap-1.5">
                            <a href="/merchant-brothers/admin/contact/view.php?id=<?= $msg['id'] ?>"
                               class="w-7 h-7 flex items-center justify-center rounded-lg bg-blue-50 text-blue-500 hover:bg-blue-500 hover:text-white transition-colors" title="View Message">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </a>
                            <a href="/merchant-brothers/admin/contact/delete.php?id=<?= $msg['id'] ?>&csrf=<?= csrf_token() ?>"
                               data-confirm-title="Delete Contact Message?"
                               data-confirm-message="Are you sure you want to delete the message from &quot;<?= e($msg['full_name']) ?>&quot;? This action cannot be undone."
                               data-confirm-label="Delete Message"
                               class="btn-delete w-7 h-7 flex items-center justify-center rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-colors" title="Delete">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($messages)): ?>
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                        <i class="fa-solid fa-comments text-3xl mb-3 block opacity-30"></i>
                        No contact messages found.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-6 py-4 border-t border-gray-50">
        <?= render_pagination($pag, $baseUrl) ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
