<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Sub-Categories Management';
$active_nav = 'subcategories';

$stmt = $pdo->query("
    SELECT sc.*, c.name AS parent_category_name 
    FROM sub_categories sc 
    LEFT JOIN categories c ON c.id = sc.category_id 
    ORDER BY c.sort_order ASC, sc.sort_order ASC, sc.name ASC
");
$subCategories = $stmt->fetchAll();

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<div id="flash-message"><?= render_flash() ?></div>

<div class="flex items-center justify-between mb-6">
    <div>
        <h2 class="text-xl font-bold text-gray-800">Sub-Categories</h2>
        <p class="text-sm text-gray-500">Manage hierarchical sub-categories under parent categories.</p>
    </div>
    <a href="/merchant-brothers/admin/subcategories/create.php"
       class="bg-brand-dark text-white px-4 py-2.5 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors inline-flex items-center gap-2">
        <i class="fa-solid fa-plus text-xs"></i> Add Sub-Category
    </a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-100 text-gray-400 uppercase text-[11px] font-bold tracking-wider">
                    <th class="py-4 px-6">ID</th>
                    <th class="py-4 px-6">Sub-Category Name</th>
                    <th class="py-4 px-6">Parent Category</th>
                    <th class="py-4 px-6">Slug</th>
                    <th class="py-4 px-6">Status</th>
                    <th class="py-4 px-6 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 font-medium text-gray-700">
                <?php foreach ($subCategories as $sc): ?>
                <tr class="hover:bg-gray-50/50 transition-colors">
                    <td class="py-4 px-6 text-gray-400 font-mono text-xs"><?= $sc['id'] ?></td>
                    <td class="py-4 px-6 font-bold text-brand-dark"><?= e($sc['name']) ?></td>
                    <td class="py-4 px-6">
                        <span class="inline-block px-2.5 py-1 bg-brand-medium/10 text-brand-dark rounded-lg text-xs font-semibold">
                            <?= e($sc['parent_category_name'] ?: 'Unassigned') ?>
                        </span>
                    </td>
                    <td class="py-4 px-6 font-mono text-xs text-gray-500"><?= e($sc['slug']) ?></td>
                    <td class="py-4 px-6">
                        <?php if ($sc['status'] === 'active'): ?>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                        </span>
                        <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                            <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Inactive
                        </span>
                        <?php endif; ?>
                    </td>
                    <td class="py-4 px-6 text-right space-x-2">
                        <a href="/merchant-brothers/admin/subcategories/edit.php?id=<?= $sc['id'] ?>"
                           class="text-gray-400 hover:text-brand-dark transition-colors p-1" title="Edit">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>
                        <a href="/merchant-brothers/admin/subcategories/delete.php?id=<?= $sc['id'] ?>&csrf=<?= csrf_token() ?>"
                           data-confirm-title="Delete Sub-Category?"
                           data-confirm-message="Are you sure you want to delete &quot;<?= e($sc['name']) ?>&quot;? This action cannot be undone."
                           data-confirm-label="Delete Sub-Category"
                           class="btn-delete text-gray-400 hover:text-red-600 transition-colors p-1" title="Delete">
                            <i class="fa-solid fa-trash-can"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>

                <?php if (empty($subCategories)): ?>
                <tr>
                    <td colspan="6" class="py-8 text-center text-gray-400">No sub-categories found.</td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
