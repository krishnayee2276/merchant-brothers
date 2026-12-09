<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Inquiries (RFQ)';
$active_nav = 'inquiries';

$search  = trim($_GET['search'] ?? '');
$filter  = $_GET['filter'] ?? 'all'; // all | unread | read | pending | completed
$perPage = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$conditions = [];
$params      = [];

if ($search !== '') {
    $conditions[] = '(full_name LIKE ? OR email LIKE ? OR company LIKE ? OR product_name LIKE ? OR parts LIKE ? OR city LIKE ? OR country LIKE ?)';
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%", "%$search%", "%$search%", "%$search%"]);
}

if ($filter === 'unread')    { $conditions[] = 'is_read = 0'; }
if ($filter === 'read')      { $conditions[] = 'is_read = 1'; }
if ($filter === 'pending')   { $conditions[] = 'status = "pending"'; }
if ($filter === 'completed') { $conditions[] = 'status = "completed"'; }

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM inquiries $where");
$totalStmt->execute($params);
$total = (int) $totalStmt->fetchColumn();
$pag   = paginate($total, $perPage, $currentPage);

$dataStmt = $pdo->prepare(
    "SELECT id, full_name, company, email, phone, city, country, category, product_name, parts, quantity, attachment, contact_method, status, is_read, created_at
     FROM inquiries $where
     ORDER BY is_read ASC, created_at DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$dataStmt->execute($params);
$inquiries = $dataStmt->fetchAll();

$baseUrl = '/merchant-brothers/admin/inquiries/?search=' . urlencode($search) . '&filter=' . urlencode($filter);

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<div id="flash-message"><?= render_flash() ?></div>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">RFQ Inquiries</h2>
        <p class="text-sm text-gray-500 mt-1"><?= $total ?> inquiry/inquiries found</p>
    </div>
</div>

<!-- Filters -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" action="" class="flex flex-wrap gap-3 items-center">
        <div class="relative flex-1 min-w-[200px]">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="search" value="<?= e($search) ?>"
                   placeholder="Search by name, email, product, city…"
                   class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-medium transition">
        </div>
        <!-- Status filter tabs -->
        <div class="flex flex-wrap gap-1 bg-gray-100 rounded-xl p-1 text-xs font-semibold">
            <?php 
            $tabs = [
                'all' => 'All',
                'unread' => 'Unread',
                'read' => 'Read',
                'pending' => 'Pending',
                'completed' => 'Completed'
            ];
            foreach ($tabs as $val => $label): 
            ?>
            <a href="/merchant-brothers/admin/inquiries/?filter=<?= $val ?>&search=<?= urlencode($search) ?>"
               class="px-3 py-1.5 rounded-lg transition-colors <?= $filter === $val ? 'bg-white shadow-sm text-brand-dark' : 'text-gray-500 hover:text-gray-700' ?>">
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="bg-brand-dark text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-brand-medium transition-colors">Search</button>
        <?php if ($search || $filter !== 'all'): ?>
        <a href="/merchant-brothers/admin/inquiries/" class="px-4 py-2.5 rounded-xl text-sm font-semibold border border-gray-200 text-gray-500 hover:bg-gray-50 transition-colors">Reset</a>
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
                    <th class="px-5 py-3 text-left">Client Info</th>
                    <th class="px-5 py-3 text-left">Product / Part</th>
                    <th class="px-5 py-3 text-center">Attachment</th>
                    <th class="px-5 py-3 text-center">Read Status</th>
                    <th class="px-5 py-3 text-center">RFQ Status</th>
                    <th class="px-5 py-3 text-left">Date</th>
                    <th class="px-5 py-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($inquiries as $i => $inq): ?>
                <tr class="<?= !$inq['is_read'] ? 'bg-amber-50/40' : '' ?>">
                    <td class="px-5 py-4 text-gray-400 text-xs"><?= $pag['offset'] + $i + 1 ?></td>
                    <td class="px-5 py-4">
                        <p class="font-semibold text-gray-800 <?= !$inq['is_read'] ? 'font-bold' : '' ?>">
                            <?= e($inq['full_name']) ?>
                        </p>
                        <p class="text-xs text-gray-500"><?= e($inq['email']) ?> <?= $inq['company'] ? '• ' . e($inq['company']) : '' ?></p>
                        <?php if ($inq['city'] || $inq['country']): ?>
                        <p class="text-[11px] text-gray-400"><i class="fa-solid fa-location-dot text-[10px]"></i> <?= e(implode(', ', array_filter([$inq['city'], $inq['country']]))) ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4">
                        <p class="font-bold text-brand-dark text-xs"><?= e($inq['product_name'] ?: $inq['parts']) ?></p>
                        <p class="text-[11px] text-gray-500">Qty: <?= (int)$inq['quantity'] ?> | Category: <?= e($inq['category'] ?? 'General') ?></p>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <?php if (!empty($inq['attachment'])): ?>
                        <a href="/merchant-brothers/uploads/<?= e($inq['attachment']) ?>" download target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-brand-medium hover:underline">
                            <i class="fa-solid fa-paperclip"></i> File
                        </a>
                        <?php else: ?>
                        <span class="text-xs text-gray-300">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <?php if (!$inq['is_read']): ?>
                        <span class="bg-red-100 text-red-700 text-[11px] font-bold px-2.5 py-1 rounded-full">Unread</span>
                        <?php else: ?>
                        <span class="bg-gray-100 text-gray-600 text-[11px] font-semibold px-2.5 py-1 rounded-full">Read</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-center">
                        <?php if (($inq['status'] ?? 'pending') === 'completed'): ?>
                        <a href="/merchant-brothers/admin/inquiries/toggle-status.php?id=<?= $inq['id'] ?>&status=pending&csrf=<?= csrf_token() ?>" class="bg-green-100 text-green-700 hover:bg-green-200 text-[11px] font-bold px-2.5 py-1 rounded-full inline-block transition-colors" title="Click to mark Pending">
                            Completed <i class="fa-solid fa-check text-[10px]"></i>
                        </a>
                        <?php else: ?>
                        <a href="/merchant-brothers/admin/inquiries/toggle-status.php?id=<?= $inq['id'] ?>&status=completed&csrf=<?= csrf_token() ?>" class="bg-yellow-100 text-yellow-800 hover:bg-yellow-200 text-[11px] font-bold px-2.5 py-1 rounded-full inline-block transition-colors" title="Click to mark Completed">
                            Pending <i class="fa-solid fa-clock text-[10px]"></i>
                        </a>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-4 text-xs text-gray-400 whitespace-nowrap"><?= fmt_date($inq['created_at']) ?></td>
                    <td class="px-5 py-4">
                        <div class="flex items-center justify-center gap-1.5">
                            <a href="/merchant-brothers/admin/inquiries/view.php?id=<?= $inq['id'] ?>"
                               class="w-7 h-7 flex items-center justify-center rounded-lg bg-blue-50 text-blue-500 hover:bg-blue-500 hover:text-white transition-colors" title="View Detail">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </a>
                            <a href="/merchant-brothers/admin/inquiries/delete.php?id=<?= $inq['id'] ?>&csrf=<?= csrf_token() ?>"
                               data-confirm-title="Delete RFQ Inquiry?"
                               data-confirm-message="Are you sure you want to delete the inquiry from &quot;<?= e($inq['full_name']) ?>&quot;? This action cannot be undone."
                               data-confirm-label="Delete Inquiry"
                               class="btn-delete w-7 h-7 flex items-center justify-center rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-colors" title="Delete">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($inquiries)): ?>
                <tr>
                    <td colspan="8" class="px-6 py-12 text-center text-gray-400">
                        <i class="fa-solid fa-inbox text-3xl mb-3 block opacity-30"></i>
                        No inquiries found matching your criteria.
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
