<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo = getPDO();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM sub_categories WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$subCategory = $stmt->fetch();

if (!$subCategory) {
    flash('error', 'Sub-category not found.');
    header('Location: /merchant-brothers/admin/subcategories/');
    exit;
}

$page_title = 'Edit Sub-Category';
$active_nav = 'subcategories';
$errors     = [];

$allCategories = $pdo->query('SELECT id, name FROM categories WHERE status="active" ORDER BY sort_order, name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(true);

    $name        = trim($_POST['name'] ?? '');
    $category_id = (int) ($_POST['category_id'] ?? 0);
    $status      = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
    $sort_order  = (int) ($_POST['sort_order'] ?? 0);

    if ($name === '')        $errors['name'] = 'Sub-category name is required.';
    if ($category_id === 0) $errors['category_id'] = 'Please select a parent category.';

    if (empty($errors)) {
        $slug = unique_slug($name, 'sub_categories', $id);

        $stmt = $pdo->prepare('UPDATE sub_categories SET category_id = ?, name = ?, slug = ?, status = ?, sort_order = ? WHERE id = ?');
        $stmt->execute([$category_id, $name, $slug, $status, $sort_order, $id]);

        flash('success', "Sub-category \"$name\" updated successfully.");
        csrf_regenerate();
        header('Location: /merchant-brothers/admin/subcategories/');
        exit;
    }
    $subCategory = array_merge($subCategory, $_POST);
}

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<div class="max-w-2xl mx-auto bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
    <h2 class="text-xl font-bold text-gray-800 mb-6">Edit Sub-Category</h2>

    <form action="" method="POST" class="space-y-6">
        <?= csrf_field() ?>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
                Parent Category <span class="text-red-500">*</span>
            </label>
            <select name="category_id" class="admin-input <?= isset($errors['category_id']) ? 'border-red-400' : '' ?>">
                <option value="0">— Select Parent Category —</option>
                <?php foreach ($allCategories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= (int)$subCategory['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?>
            <p class="text-red-500 text-xs mt-1"><?= e($errors['category_id']) ?></p>
            <?php endif; ?>
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">
                Sub-Category Name <span class="text-red-500">*</span>
            </label>
            <input type="text" name="name" value="<?= e($subCategory['name'] ?? '') ?>"
                   class="admin-input <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
            <?php if (isset($errors['name'])): ?>
            <p class="text-red-500 text-xs mt-1"><?= e($errors['name']) ?></p>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                <select name="status" class="admin-input">
                    <option value="active" <?= ($subCategory['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= ($subCategory['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Sort Order</label>
                <input type="number" name="sort_order" value="<?= (int)($subCategory['sort_order'] ?? 0) ?>" class="admin-input">
            </div>
        </div>

        <div class="flex gap-4 pt-4 border-t border-gray-100">
            <button type="submit" class="bg-brand-dark text-white px-6 py-3 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors">
                Update Sub-Category
            </button>
            <a href="/merchant-brothers/admin/subcategories/" class="px-6 py-3 rounded-xl border border-gray-200 text-gray-600 font-semibold text-sm hover:bg-gray-50 transition-colors">
                Cancel
            </a>
        </div>
    </form>
</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
