<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Products';
$active_nav = 'products';

$search  = trim($_GET['search'] ?? '');
$catFilter = (int) ($_GET['cat'] ?? 0);
$perPage   = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));

$conditions = [];
$params      = [];

if ($search !== '') {
    $conditions[] = '(p.name LIKE ? OR p.part_number LIKE ? OR p.brand LIKE ?)';
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($catFilter > 0) {
    $conditions[] = 'p.category_id = ?';
    $params[]     = $catFilter;
}

$where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

$totalStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM products p $where"
);
$totalStmt->execute($params);
$total = (int) $totalStmt->fetchColumn();
$pag   = paginate($total, $perPage, $currentPage);

$dataStmt = $pdo->prepare(
    "SELECT p.id, p.name, p.part_number, p.brand, p.model, p.status, p.image, p.created_at,
            c.name AS category_name
     FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     $where
     ORDER BY p.created_at DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}"
);
$dataStmt->execute($params);
$products = $dataStmt->fetchAll();

$allCategories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$baseUrl = '/merchant-brothers/admin/products/?search=' . urlencode($search) . '&cat=' . $catFilter;

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<div id="flash-message"><?= render_flash() ?></div>

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Products</h2>
        <p class="text-sm text-gray-500 mt-1"><?= $total ?> total products</p>
    </div>
    <a href="/merchant-brothers/admin/products/create.php"
       class="inline-flex items-center gap-2 bg-brand-dark text-white px-4 py-2.5 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors shadow-sm">
        <i class="fa-solid fa-plus"></i> Add Product
    </a>
</div>

<!-- Filters -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 mb-5">
    <form method="GET" action="" class="flex flex-wrap gap-3">
        <div class="relative flex-1 min-w-[200px]">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="search" value="<?= e($search) ?>"
                   placeholder="Search by name, part number, brand…"
                   class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-medium transition">
        </div>
        <select name="cat" class="admin-input w-auto min-w-[160px]" onchange="this.form.submit()">
            <option value="0">All Categories</option>
            <?php foreach ($allCategories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $catFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                <?= e($cat['name']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="bg-brand-dark text-white px-4 py-2.5 rounded-xl text-sm font-semibold hover:bg-brand-medium transition-colors">
            Filter
        </button>
        <?php if ($search || $catFilter): ?>
        <a href="/merchant-brothers/admin/products/" class="px-4 py-2.5 rounded-xl text-sm font-semibold border border-gray-200 text-gray-500 hover:bg-gray-50 transition-colors">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- Table -->
<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm data-table">
            <thead class="bg-gray-50 border-b border-gray-100">
                <tr class="text-[11px] text-gray-500 uppercase tracking-wider">
                    <th class="px-2.5 py-3 text-left w-8">#</th>
                    <th class="px-2.5 py-3 text-left">Product</th>
                    <th class="px-2.5 py-3 text-left">Part No.</th>
                    <th class="px-2.5 py-3 text-left">Category</th>
                    <th class="px-2.5 py-3 text-left">Brand</th>
                    <th class="px-2.5 py-3 text-center">Status</th>
                    <th class="px-2.5 py-3 text-left">Added</th>
                    <th class="px-2.5 py-3 text-center sticky right-0 bg-gray-50 lg:static">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($products as $i => $prod): ?>
                <tr>
                    <td class="px-2.5 py-3.5 text-gray-400 text-xs"><?= $pag['offset'] + $i + 1 ?></td>
                    <td class="px-2.5 py-3.5">
                        <div class="flex items-center gap-2 min-w-0">
                            <?php if (!empty($prod['image'])): ?>
                            <img src="/merchant-brothers/uploads/<?= e($prod['image']) ?>"
                                 alt="<?= e($prod['name']) ?>"
                                 class="w-8 h-8 rounded-lg object-contain bg-gray-50 border border-gray-100 shrink-0 p-0.5">
                            <?php else: ?>
                            <div class="w-8 h-8 rounded-lg bg-gray-100 flex items-center justify-center shrink-0">
                                <i class="fa-solid fa-box text-gray-300 text-xs"></i>
                            </div>
                            <?php endif; ?>
                            <span class="font-medium text-gray-800 max-w-[155px] truncate text-xs sm:text-sm" title="<?= e($prod['name']) ?>">
                                <?= e($prod['name']) ?>
                            </span>
                        </div>
                    </td>
                    <td class="px-2.5 py-3.5">
                        <code class="text-[11px] bg-gray-100 px-1.5 py-0.5 rounded text-gray-600 block max-w-[105px] truncate" title="<?= e($prod['part_number'] ?: '—') ?>">
                            <?= e($prod['part_number'] ?: '—') ?>
                        </code>
                    </td>
                    <td class="px-2.5 py-3.5 text-gray-500 text-xs">
                        <span class="block max-w-[120px] truncate" title="<?= e($prod['category_name'] ?? '—') ?>">
                            <?= e($prod['category_name'] ?? '—') ?>
                        </span>
                    </td>
                    <td class="px-2.5 py-3.5 text-gray-500 text-xs">
                        <span class="block max-w-[85px] truncate" title="<?= e($prod['brand'] ?: '—') ?>">
                            <?= e($prod['brand'] ?: '—') ?>
                        </span>
                    </td>
                    <td class="px-2.5 py-3.5 text-center whitespace-nowrap">
                        <span class="badge-<?= $prod['status'] ?> text-[11px] font-bold px-2 py-0.5 rounded-full">
                            <?= ucfirst($prod['status']) ?>
                        </span>
                    </td>
                    <td class="px-2.5 py-3.5 text-gray-400 text-[11px] whitespace-nowrap" title="<?= e(fmt_date($prod['created_at'])) ?>">
                        <?= e(date('d M Y', strtotime($prod['created_at']))) ?>
                    </td>
                    <td class="px-2.5 py-3.5 sticky right-0 bg-white lg:static">
                        <div class="flex items-center justify-center gap-1">
                            <a href="/merchant-brothers/admin/products/view.php?id=<?= $prod['id'] ?>"
                               class="w-7 h-7 flex items-center justify-center rounded-lg bg-blue-50 text-blue-500 hover:bg-blue-500 hover:text-white transition-colors" title="View Product">
                                <i class="fa-solid fa-eye text-xs"></i>
                            </a>
                            <a href="/merchant-brothers/admin/products/edit.php?id=<?= $prod['id'] ?>"
                               class="w-7 h-7 flex items-center justify-center rounded-lg bg-brand-dark/10 text-brand-dark hover:bg-brand-dark hover:text-white transition-colors" title="Edit Product">
                                <i class="fa-solid fa-pencil text-xs"></i>
                            </a>
                            <a href="/merchant-brothers/admin/products/delete.php?id=<?= $prod['id'] ?>&csrf=<?= csrf_token() ?>"
                               data-confirm-title="Delete Product?"
                               data-confirm-message="Are you sure you want to delete &quot;<?= e($prod['name']) ?>&quot;? This action cannot be undone."
                               data-confirm-label="Delete Product"
                               class="btn-delete w-7 h-7 flex items-center justify-center rounded-lg bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-colors" title="Delete Product">
                                <i class="fa-solid fa-trash text-xs"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                <tr>
                    <td colspan="8" class="px-6 py-12 text-center text-gray-400">
                        <i class="fa-solid fa-boxes-stacked text-3xl mb-3 block opacity-30"></i>
                        <?= $search || $catFilter ? 'No products match your filters.' : 'No products yet. Add your first product!' ?>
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
