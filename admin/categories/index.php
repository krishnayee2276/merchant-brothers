<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Categories';
$active_nav = 'categories';

// ── Search & Pagination ───────────────────────────────────
$search  = trim($_GET['search'] ?? '');
$perPage = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$whereClause = '';
$params      = [];
if ($search !== '') {
    $whereClause = 'WHERE name LIKE ? OR slug LIKE ?';
    $params      = ["%$search%", "%$search%"];
}

$totalStmt = $pdo->prepare("SELECT COUNT(*) FROM categories $whereClause");
$totalStmt->execute($params);
$total = (int) $totalStmt->fetchColumn();
$pag   = paginate($total, $perPage, $currentPage);

$dataStmt = $pdo->prepare(
    "SELECT id, name, slug, status, image, sort_order, created_at
     FROM categories $whereClause
     ORDER BY sort_order ASC, id ASC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$dataStmt->execute($params);
$categories = $dataStmt->fetchAll();

$baseUrl = '/merchant-brothers/admin/categories/?search=' . urlencode($search);

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<div id="flash-message"><?= render_flash() ?></div>

<!-- Header row -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Categories</h2>
        <p class="text-sm text-gray-500 mt-1"><?= $total ?> total categories</p>
    </div>
    <a href="/merchant-brothers/admin/categories/create.php"
       class="inline-flex items-center gap-2 bg-brand-dark text-white px-4 py-2.5 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors shadow-sm">
        <i class="fa-solid fa-plus"></i> Add Category
    </a>
</div>

<!-- Search -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" action="" class="flex gap-3">
        <div class="relative flex-1">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="search" value="<?= e($search) ?>"
                   placeholder="Search categories by name or slug…"
                   class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-medium focus:border-transparent transition">
        </div>
        <button type="submit"
                class="bg-brand-dark text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-brand-medium transition-colors">
            Search
        </button>
        <?php if ($search): ?>
        <a href="/merchant-brothers/admin/categories/"
           class="px-4 py-2.5 rounded-xl text-sm font-semibold border border-gray-200 text-gray-500 hover:bg-gray-50 transition-colors">
            Clear
        </a>
        <?php endif; ?>
    </form>
</div>

<!-- Table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm data-table">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-xs text-gray-500 uppercase tracking-wider">
                    <th class="px-6 py-3 text-left">#</th>
                    <th class="px-6 py-3 text-left">Category</th>
                    <th class="px-6 py-3 text-left">Slug</th>
                    <th class="px-6 py-3 text-center">Status</th>
                    <th class="px-6 py-3 text-center">Order</th>
                    <th class="px-6 py-3 text-left">Created</th>
                    <th class="px-6 py-3 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($categories as $i => $cat): ?>
                <tr>
                    <td class="px-6 py-4 text-gray-400 text-xs">
                        <?= ($pag['offset'] + $i + 1) ?>
                    </td>
                    <td class="px-6 py-4">
                        <div class="flex items-center gap-3">
                            <?php if (!empty($cat['image'])): ?>
                            <img src="/merchant-brothers/uploads/<?= e($cat['image']) ?>"
                                 class="w-9 h-9 rounded-lg object-cover border border-gray-100">
                            <?php else: ?>
                            <div class="w-9 h-9 rounded-lg bg-brand-dark/10 flex items-center justify-center">
                                <i class="fa-solid fa-layer-group text-brand-dark/40 text-sm"></i>
                            </div>
                            <?php endif; ?>
                            <span class="font-semibold text-gray-800"><?= e($cat['name']) ?></span>
                        </div>
                    </td>
                    <td class="px-6 py-4">
                        <code class="text-xs bg-gray-100 px-2 py-1 rounded text-gray-600"><?= e($cat['slug']) ?></code>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <span class="badge-<?= $cat['status'] ?> text-[11px] font-bold px-2.5 py-1 rounded-full">
                            <?= ucfirst($cat['status']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-4 text-center text-gray-500 text-xs"><?= $cat['sort_order'] ?></td>
                    <td class="px-6 py-4 text-gray-400 text-xs"><?= fmt_date($cat['created_at']) ?></td>
                    <td class="px-6 py-4">
                        <div class="flex items-center justify-center gap-2">
                            <a href="/merchant-brothers/admin/categories/edit.php?id=<?= $cat['id'] ?>"
                               class="w-8 h-8 flex items-center justify-center rounded-lg bg-brand-dark/10 text-brand-dark hover:bg-brand-dark hover:text-white transition-colors"
                               title="Edit">
                                <i class="fa-solid fa-pencil text-xs"></i>
                            </a>
                            <a href="/merchant-brothers/admin/categories/delete.php?id=<?= $cat['id'] ?>&csrf=<?= csrf_token() ?>"
                               data-confirm-title="Delete Category?"
                               data-confirm-message="Are you sure you want to delete &quot;<?= e($cat['name']) ?>&quot;? This action cannot be undone."
                               data-confirm-label="Delete Category"
                               class="btn-delete w-7 h-7 flex items-center justify-center rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-colors" title="Delete">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($categories)): ?>
                <tr>
                    <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                        <i class="fa-solid fa-layer-group text-3xl mb-3 block opacity-30"></i>
                        <?= $search ? 'No categories match your search.' : 'No categories yet. Add your first category!' ?>
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="px-6 py-4 border-t border-gray-50">
        <?= render_pagination($pag, $baseUrl) ?>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
