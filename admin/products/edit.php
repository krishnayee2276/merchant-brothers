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

$prodStmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$prodStmt->execute([$id]);
$product = $prodStmt->fetch();
if (!$product) { flash('error', 'Product not found.'); header('Location: /merchant-brothers/admin/products/'); exit; }

$page_title    = 'Edit Product';
$active_nav    = 'products';
$errors        = [];
$allCategories = $pdo->query('SELECT id, name FROM categories WHERE status="active" ORDER BY sort_order, name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(true);

    $name            = trim($_POST['name'] ?? '');
    $category_id     = (int) ($_POST['category_id'] ?? 0);
    $sub_category_id = (int) ($_POST['sub_category_id'] ?? 0);
    $brand           = trim($_POST['brand'] ?? '');
    $model           = trim($_POST['model'] ?? '');
    $part_number     = trim($_POST['part_number'] ?? '');
    $description     = trim($_POST['description'] ?? '');
    $status          = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';
    $customSlug      = trim($_POST['slug'] ?? '');

    if ($name === '')        $errors['name'] = 'Product name is required.';
    if ($category_id === 0) $errors['category_id'] = 'Please select a category.';

    if (empty($errors)) {
        $slug  = $customSlug !== '' ? unique_slug($customSlug, 'products', $id) : unique_slug($name, 'products', $id);
        $image = $product['image'];

        if (!empty($_FILES['image']['tmp_name'])) {
            $newImg = handle_upload('image', 'products');
            if ($newImg) { delete_upload($product['image']); $image = $newImg; }
        }
        if (!empty($_POST['remove_image'])) { delete_upload($product['image']); $image = null; }

        // Gallery – keep existing, append new ones
        $gallery = json_decode($product['gallery'] ?? '[]', true) ?: [];
        if (!empty($_FILES['gallery']['tmp_name'][0])) {
            $fileCount = count($_FILES['gallery']['tmp_name']);
            for ($i = 0; $i < min($fileCount, 6); $i++) {
                $origFiles = $_FILES;
                $_FILES['_gimg'] = [
                    'name' => $_FILES['gallery']['name'][$i], 'type' => $_FILES['gallery']['type'][$i],
                    'tmp_name' => $_FILES['gallery']['tmp_name'][$i], 'error' => $_FILES['gallery']['error'][$i],
                    'size' => $_FILES['gallery']['size'][$i],
                ];
                $gPath = handle_upload('_gimg', 'products');
                $_FILES = $origFiles;
                if ($gPath) $gallery[] = $gPath;
            }
        }

        $stmt = $pdo->prepare(
            'UPDATE products SET category_id=?, sub_category_id=?, name=?, slug=?, brand=?, model=?, part_number=?,
             description=?, image=?, gallery=?, status=? WHERE id=?'
        );
        $stmt->execute([
            $category_id, $sub_category_id > 0 ? $sub_category_id : null, $name, $slug,
            $brand ?: null, $model ?: null, $part_number ?: null,
            $description ?: null, $image,
            $gallery ? json_encode($gallery) : null,
            $status, $id
        ]);

        flash('success', "Product \"$name\" updated.");
        csrf_regenerate();
        header('Location: /merchant-brothers/admin/products/');
        exit;
    }
    // Re-populate
    $product = array_merge($product, $_POST);
}

$gallery = json_decode($product['gallery'] ?? '[]', true) ?: [];

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-400 mb-6">
    <a href="/merchant-brothers/admin/products/" class="hover:text-brand-dark">Products</a>
    <i class="fa-solid fa-chevron-right text-xs"></i>
    <span class="text-gray-700 font-medium">Edit: <?= e($product['name']) ?></span>
</nav>

<h2 class="text-2xl font-bold text-gray-800 mb-6">Edit Product</h2>
<div id="flash-message"><?= render_flash() ?></div>

<form method="POST" action="" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Main col -->
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-5 pb-3 border-b border-gray-100">Basic Information</h3>
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2" for="input-name">
                            Product Name <span class="text-red-500">*</span>
                        </label>
                        <input id="input-name" type="text" name="name"
                               value="<?= e($product['name']) ?>"
                               class="admin-input <?= isset($errors['name']) ? 'border-red-400' : '' ?>">
                        <?php if (isset($errors['name'])): ?>
                        <p class="text-red-500 text-xs mt-1"><?= e($errors['name']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2" for="input-slug">SEO Slug</label>
                        <input id="input-slug" type="text" name="slug"
                               value="<?= e($product['slug']) ?>" class="admin-input font-mono text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Description</label>
                        <textarea name="description" rows="5"
                                  class="admin-input resize-y"><?= e($product['description'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-5 pb-3 border-b border-gray-100">Specifications</h3>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Brand</label>
                        <input type="text" name="brand" value="<?= e($product['brand'] ?? '') ?>" class="admin-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Model</label>
                        <input type="text" name="model" value="<?= e($product['model'] ?? '') ?>" class="admin-input">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Part Number</label>
                        <input type="text" name="part_number" value="<?= e($product['part_number'] ?? '') ?>" class="admin-input font-mono">
                    </div>
                </div>
            </div>

            <!-- Gallery -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-5 pb-3 border-b border-gray-100">Product Gallery</h3>
                <?php if (!empty($gallery)): ?>
                <div class="gallery-grid mb-4">
                    <?php foreach ($gallery as $gImg): ?>
                    <img src="/merchant-brothers/uploads/<?= e($gImg) ?>" title="Gallery image">
                    <?php endforeach; ?>
                </div>
                <p class="text-xs text-gray-400 mb-3">Upload new images to append to the gallery.</p>
                <?php endif; ?>
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-5 text-center hover:border-brand-medium transition-colors">
                    <label class="cursor-pointer inline-block bg-gray-700 text-white text-xs font-semibold px-4 py-2 rounded-lg hover:bg-gray-600 transition-colors">
                        Add Gallery Images
                        <input id="gallery-input" type="file" name="gallery[]" accept="image/*" multiple class="hidden">
                    </label>
                </div>
                <div id="gallery-preview" class="gallery-grid mt-4"></div>
            </div>
        </div>

        <!-- Sidebar col -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-5 pb-3 border-b border-gray-100">Publish</h3>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Status</label>
                        <select name="status" class="admin-input">
                            <option value="active"   <?= $product['status'] === 'active'   ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $product['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Main Category <span class="text-red-500">*</span>
                        </label>
                        <select id="category_id" name="category_id" class="admin-input <?= isset($errors['category_id']) ? 'border-red-400' : '' ?>" onchange="updateSubCategories(this.value)">
                            <option value="0">— Select Category —</option>
                            <?php foreach ($allCategories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"
                                    <?= (int)$product['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                                <?= e($cat['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">
                            Sub-Category
                        </label>
                        <select id="sub_category_id" name="sub_category_id" class="admin-input">
                            <option value="0">— Select Sub-Category —</option>
                        </select>
                    </div>
                </div>

                <script>
                function updateSubCategories(catId, selectedSubId = 0) {
                    const subSelect = document.getElementById('sub_category_id');
                    subSelect.innerHTML = '<option value="0">— Select Sub-Category —</option>';
                    if (!catId || catId == 0) return;
                    
                    fetch('/merchant-brothers/admin/products/get_subcategories.php?category_id=' + catId)
                        .then(res => res.json())
                        .then(subs => {
                            subs.forEach(s => {
                                const opt = document.createElement('option');
                                opt.value = s.id;
                                opt.textContent = s.name;
                                if (selectedSubId && s.id == selectedSubId) opt.selected = true;
                                subSelect.appendChild(opt);
                            });
                        }).catch(err => console.error(err));
                }
                document.addEventListener('DOMContentLoaded', () => {
                    const catVal = document.getElementById('category_id').value;
                    const oldSubVal = <?= (int)($product['sub_category_id'] ?? 0) ?>;
                    if (catVal > 0) {
                        updateSubCategories(catVal, oldSubVal);
                    }
                });
                </script>
                </div>
                <div class="flex gap-3 mt-5">
                    <button type="submit" class="flex-1 bg-brand-dark text-white py-3 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors">
                        <i class="fa-solid fa-floppy-disk mr-2"></i>Save
                    </button>
                    <a href="/merchant-brothers/admin/products/"
                       class="flex-1 text-center py-3 rounded-xl font-semibold text-sm border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">Cancel</a>
                </div>
            </div>

            <!-- Main Image -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-4 pb-3 border-b border-gray-100">Main Image</h3>
                <?php if (!empty($product['image'])): ?>
                <div class="flex items-center gap-3 mb-3 p-3 bg-gray-50 rounded-xl">
                    <img src="/merchant-brothers/uploads/<?= e($product['image']) ?>"
                         class="w-14 h-14 object-cover rounded-lg">
                    <label class="text-xs text-red-500 cursor-pointer flex items-center gap-1.5">
                        <input type="checkbox" name="remove_image" value="1"> Remove image
                    </label>
                </div>
                <?php endif; ?>
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 text-center hover:border-brand-medium transition-colors">
                    <img id="main-img-preview" src="#" class="w-full h-28 object-cover rounded-lg mb-2 hidden">
                    <label class="cursor-pointer inline-block bg-brand-dark text-white text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-brand-medium transition-colors">
                        <?= empty($product['image']) ? 'Choose Image' : 'Replace Image' ?>
                        <input type="file" name="image" accept="image/*"
                               class="hidden image-input" data-preview="main-img-preview">
                    </label>
                </div>
            </div>

        </div>
    </div>
</form>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
