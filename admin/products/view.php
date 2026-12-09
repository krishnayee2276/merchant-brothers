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

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p LEFT JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { flash('error', 'Product not found.'); header('Location: /merchant-brothers/admin/products/'); exit; }

$page_title = 'View Product';
$active_nav = 'products';
$gallery    = json_decode($product['gallery'] ?? '[]', true) ?: [];

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-400 mb-6">
    <a href="/merchant-brothers/admin/products/" class="hover:text-brand-dark">Products</a>
    <i class="fa-solid fa-chevron-right text-xs"></i>
    <span class="text-gray-700 font-medium"><?= e($product['name']) ?></span>
</nav>

<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800"><?= e($product['name']) ?></h2>
    <div class="flex gap-3">
        <a href="/merchant-brothers/admin/products/edit.php?id=<?= $product['id'] ?>"
           class="inline-flex items-center gap-2 bg-brand-dark text-white px-4 py-2.5 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors">
            <i class="fa-solid fa-pencil"></i> Edit
        </a>
        <a href="/merchant-brothers/admin/products/delete.php?id=<?= $product['id'] ?>&csrf=<?= csrf_token() ?>"
           data-confirm-title="Delete Product?"
           data-confirm-message="Are you sure you want to delete &quot;<?= e($product['name']) ?>&quot;? This action cannot be undone."
           data-confirm-label="Delete Product"
           class="btn-delete inline-flex items-center gap-2 bg-red-50 text-red-500 px-4 py-2.5 rounded-xl font-semibold text-sm hover:bg-red-500 hover:text-white transition-colors">
            <i class="fa-solid fa-trash"></i> Delete
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Main Details -->
    <div class="lg:col-span-2 space-y-6">

        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-gray-700 mb-5 pb-3 border-b border-gray-100">Product Details</h3>
            <dl class="space-y-4">
                <div class="grid grid-cols-3 gap-2">
                    <dt class="text-sm font-semibold text-gray-500">Name</dt>
                    <dd class="text-sm text-gray-800 col-span-2"><?= e($product['name']) ?></dd>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <dt class="text-sm font-semibold text-gray-500">Category</dt>
                    <dd class="text-sm text-gray-800 col-span-2"><?= e($product['category_name'] ?? '—') ?></dd>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <dt class="text-sm font-semibold text-gray-500">Brand</dt>
                    <dd class="text-sm text-gray-800 col-span-2"><?= e($product['brand'] ?? '—') ?></dd>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <dt class="text-sm font-semibold text-gray-500">Model</dt>
                    <dd class="text-sm text-gray-800 col-span-2"><?= e($product['model'] ?? '—') ?></dd>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <dt class="text-sm font-semibold text-gray-500">Part Number</dt>
                    <dd class="col-span-2">
                        <code class="text-sm bg-gray-100 px-2 py-0.5 rounded font-mono"><?= e($product['part_number'] ?? '—') ?></code>
                    </dd>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <dt class="text-sm font-semibold text-gray-500">SEO Slug</dt>
                    <dd class="col-span-2">
                        <code class="text-sm bg-gray-100 px-2 py-0.5 rounded font-mono"><?= e($product['slug']) ?></code>
                    </dd>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <dt class="text-sm font-semibold text-gray-500">Status</dt>
                    <dd class="col-span-2">
                        <span class="badge-<?= $product['status'] ?> text-xs font-bold px-2.5 py-1 rounded-full">
                            <?= ucfirst($product['status']) ?>
                        </span>
                    </dd>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <dt class="text-sm font-semibold text-gray-500">Added</dt>
                    <dd class="text-sm text-gray-800 col-span-2"><?= fmt_date($product['created_at']) ?></dd>
                </div>
                <?php if (!empty($product['description'])): ?>
                <div>
                    <dt class="text-sm font-semibold text-gray-500 mb-2">Description</dt>
                    <dd class="text-sm text-gray-700 leading-relaxed bg-gray-50 rounded-xl p-4">
                        <?= nl2br(e($product['description'])) ?>
                    </dd>
                </div>
                <?php endif; ?>
            </dl>
        </div>

        <?php if (!empty($gallery)): ?>
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-gray-700 mb-5 pb-3 border-b border-gray-100">Gallery</h3>
            <div class="gallery-grid">
                <?php foreach ($gallery as $gImg): ?>
                <img src="/merchant-brothers/uploads/<?= e($gImg) ?>" alt="Gallery">
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- Sidebar -->
    <div class="space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="font-bold text-gray-700 mb-4 pb-3 border-b border-gray-100">Main Image</h3>
            <?php if (!empty($product['image'])): ?>
            <img src="/merchant-brothers/uploads/<?= e($product['image']) ?>"
                 class="w-full rounded-xl object-cover border border-gray-100">
            <?php else: ?>
            <div class="w-full h-48 bg-gray-100 rounded-xl flex items-center justify-center text-gray-300">
                <i class="fa-solid fa-image text-4xl"></i>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
