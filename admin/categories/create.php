<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Add Category';
$active_nav = 'categories';
$errors     = [];
$old        = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(true);

    $old = $_POST;
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status      = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
    $sort_order  = max(0, (int) ($_POST['sort_order'] ?? 0));

    // Validate
    if ($name === '') $errors['name'] = 'Category name is required.';
    if (mb_strlen($name) > 100) $errors['name'] = 'Name must be 100 characters or less.';

    if (empty($errors)) {
        $slug  = unique_slug($name, 'categories');
        $image = handle_upload('image', 'categories') ?: null;

        $stmt = $pdo->prepare(
            'INSERT INTO categories (name, slug, description, image, status, sort_order)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $slug, $description ?: null, $image, $status, $sort_order]);

        flash('success', "Category \"$name\" created successfully.");
        csrf_regenerate();
        header('Location: /merchant-brothers/admin/categories/');
        exit;
    }
}

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<!-- Breadcrumb -->
<nav class="flex items-center gap-2 text-sm text-gray-400 mb-6">
    <a href="/merchant-brothers/admin/categories/" class="hover:text-brand-dark">Categories</a>
    <i class="fa-solid fa-chevron-right text-xs"></i>
    <span class="text-gray-700 font-medium">Add New</span>
</nav>

<div class="max-w-2xl">
    <h2 class="text-2xl font-bold text-gray-800 mb-6">Add Category</h2>

    <div id="flash-message"><?= render_flash() ?></div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">
        <form method="POST" action="" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>

            <div class="space-y-6">

                <!-- Name -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2" for="input-name">
                        Category Name <span class="text-red-500">*</span>
                    </label>
                    <input id="input-name" type="text" name="name"
                           value="<?= e($old['name'] ?? '') ?>"
                           placeholder="e.g. Automation"
                           class="admin-input <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
                    <?php if (isset($errors['name'])): ?>
                    <p class="text-red-500 text-xs mt-1"><?= e($errors['name']) ?></p>
                    <?php endif; ?>
                </div>

                <!-- Auto Slug -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2" for="input-slug">
                        Slug <span class="text-gray-400 font-normal text-xs">(auto-generated, editable)</span>
                    </label>
                    <input id="input-slug" type="text" name="slug"
                           value="<?= e($old['slug'] ?? '') ?>"
                           placeholder="e.g. automation"
                           class="admin-input font-mono text-sm">
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2" for="description">
                        Description
                    </label>
                    <textarea id="description" name="description" rows="3"
                              placeholder="Short description of this category…"
                              class="admin-input resize-none"><?= e($old['description'] ?? '') ?></textarea>
                </div>

                <!-- Image -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Category Image</label>
                    <div class="border-2 border-dashed border-gray-200 rounded-xl p-6 text-center hover:border-brand-medium transition-colors">
                        <img id="image-preview" src="#" alt="Preview"
                             class="h-32 object-cover rounded-lg mx-auto mb-3 hidden">
                        <i class="fa-solid fa-image text-3xl text-gray-300 mb-3 block" id="upload-icon"></i>
                        <p class="text-sm text-gray-400 mb-3">JPG, PNG, WEBP – max 3MB</p>
                        <label class="cursor-pointer inline-block bg-brand-dark text-white text-xs font-semibold px-4 py-2 rounded-lg hover:bg-brand-medium transition-colors">
                            Choose File
                            <input type="file" name="image" accept="image/*"
                                   class="hidden image-input" data-preview="image-preview">
                        </label>
                    </div>
                </div>

                <!-- Status & Sort -->
                <div class="grid grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2" for="status">Status</label>
                        <select id="status" name="status" class="admin-input">
                            <option value="active"   <?= ($old['status'] ?? 'active') === 'active'   ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($old['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2" for="sort_order">Sort Order</label>
                        <input id="sort_order" type="number" name="sort_order" min="0" max="999"
                               value="<?= (int) ($old['sort_order'] ?? 0) ?>"
                               class="admin-input">
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex gap-3 pt-2">
                    <button type="submit"
                            class="bg-brand-dark text-white px-6 py-3 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors">
                        <i class="fa-solid fa-floppy-disk mr-2"></i>Create Category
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

<script>
// Show preview and hide icon when image selected
document.querySelector('.image-input').addEventListener('change', function () {
    const preview = document.getElementById('image-preview');
    const icon    = document.getElementById('upload-icon');
    if (this.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { preview.src = e.target.result; preview.classList.remove('hidden'); icon.classList.add('hidden'); };
        reader.readAsDataURL(this.files[0]);
    }
});
</script>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
