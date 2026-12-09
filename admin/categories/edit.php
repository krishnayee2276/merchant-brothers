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

$category = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
$category->execute([$id]);
$category = $category->fetch();
if (!$category) { flash('error', 'Category not found.'); header('Location: /merchant-brothers/admin/categories/'); exit; }

$page_title = 'Edit Category';
$active_nav = 'categories';
$errors     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(true);

    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status      = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
    $sort_order  = max(0, (int) ($_POST['sort_order'] ?? 0));
    $customSlug  = trim($_POST['slug'] ?? '');

    if ($name === '') $errors['name'] = 'Category name is required.';
    if (mb_strlen($name) > 100) $errors['name'] = 'Name must be 100 characters or less.';

    if (empty($errors)) {
        $slug  = $customSlug !== '' ? unique_slug($customSlug, 'categories', $id) : unique_slug($name, 'categories', $id);
        $image = $category['image']; // keep existing

        if (!empty($_FILES['image']['tmp_name'])) {
            $newImage = handle_upload('image', 'categories');
            if ($newImage) {
                delete_upload($category['image']);
                $image = $newImage;
            }
        }

        // Remove image if requested
        if (!empty($_POST['remove_image'])) {
            delete_upload($category['image']);
            $image = null;
        }

        $stmt = $pdo->prepare(
            'UPDATE categories SET name=?, slug=?, description=?, image=?, status=?, sort_order=? WHERE id=?'
        );
        $stmt->execute([$name, $slug, $description ?: null, $image, $status, $sort_order, $id]);

        flash('success', "Category \"$name\" updated successfully.");
        csrf_regenerate();
        header('Location: /merchant-brothers/admin/categories/');
        exit;
    }
    // Re-populate with POST on error
    $category = array_merge($category, $_POST);
}

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-400 mb-6">
    <a href="/merchant-brothers/admin/categories/" class="hover:text-brand-dark">Categories</a>
    <i class="fa-solid fa-chevron-right text-xs"></i>
    <span class="text-gray-700 font-medium">Edit: <?= e($category['name']) ?></span>
</nav>

<div class="max-w-2xl">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Edit Category</h2>
    <div id="flash-message"><?= render_flash() ?></div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <form method="POST" action="" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <div class="space-y-6">

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2" for="input-name">
                        Category Name <span class="text-red-500">*</span>
                    </label>
                    <input id="input-name" type="text" name="name"
                           value="<?= e($category['name']) ?>"
                           class="admin-input <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
                    <?php if (isset($errors['name'])): ?>
                    <p class="text-red-500 text-xs mt-1"><?= e($errors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2" for="input-slug">Slug</label>
                    <input id="input-slug" type="text" name="slug"
                           value="<?= e($category['slug']) ?>"
                           class="admin-input font-mono text-sm">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Description</label>
                    <textarea name="description" rows="3"
                              class="admin-input resize-none"><?= e($category['description'] ?? '') ?></textarea>
                </div>

                <!-- Current Image -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Category Image</label>
                    <?php if (!empty($category['image'])): ?>
                    <div class="flex items-center gap-4 mb-3 p-3 bg-gray-50 rounded-xl border border-gray-100">
                        <img src="/merchant-brothers/uploads/<?= e($category['image']) ?>"
                             class="w-16 h-16 object-cover rounded-lg border border-gray-200">
                        <div>
                            <p class="text-xs font-semibold text-gray-700">Current image</p>
                            <label class="flex items-center gap-2 mt-1.5 cursor-pointer text-red-500 text-xs">
                                <input type="checkbox" name="remove_image" value="1"> Remove current image
                            </label>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="border-2 border-dashed border-gray-200 rounded-xl p-5 text-center hover:border-brand-medium transition-colors">
                        <img id="image-preview" src="#" class="h-24 object-cover rounded-lg mx-auto mb-2 hidden">
                        <p class="text-sm text-gray-400 mb-2">Upload a new image to replace</p>
                        <label class="cursor-pointer inline-block bg-brand-dark text-white text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-brand-medium transition-colors">
                            Choose File
                            <input type="file" name="image" accept="image/*"
                                   class="hidden image-input" data-preview="image-preview">
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                        <select name="status" class="admin-input">
                            <option value="active"   <?= $category['status'] === 'active'   ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $category['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Sort Order</label>
                        <input type="number" name="sort_order" min="0" max="999"
                               value="<?= (int) $category['sort_order'] ?>"
                               class="admin-input">
                    </div>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="submit"
                            class="bg-brand-dark text-white px-6 py-3 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors">
                        <i class="fa-solid fa-floppy-disk mr-2"></i>Save Changes
                    </button>
                    <a href="/merchant-brothers/admin/categories/"
                       class="px-6 py-3 rounded-xl font-semibold text-sm border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">
                        Cancel
                    </a>
                </div>

            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
