<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';
admin_session_start();
require_auth();

$pdo = getPDO();
$id  = (int) ($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM inquiries WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$inquiry = $stmt->fetch();
if (!$inquiry) { flash('error', 'Inquiry not found.'); header('Location: /merchant-brothers/admin/inquiries/'); exit; }

// Auto-mark as read when viewed
if (!$inquiry['is_read']) {
    $pdo->prepare('UPDATE inquiries SET is_read = 1 WHERE id = ?')->execute([$id]);
    $inquiry['is_read'] = 1;
}
try { sync_notification_read_by_ref($pdo, 'inquiry', $id); } catch (\Throwable $ne) {}

$page_title = 'View Inquiry Details';
$active_nav = 'inquiries';

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-400 mb-6">
    <a href="/merchant-brothers/admin/inquiries/" class="hover:text-brand-dark">Inquiries</a>
    <i class="fa-solid fa-chevron-right text-xs"></i>
    <span class="text-gray-700 font-medium">From: <?= e($inquiry['full_name']) ?></span>
</nav>

<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">RFQ Inquiry Detail</h2>
    <div class="flex items-center gap-3">
        <?php if (($inquiry['status'] ?? 'pending') === 'completed'): ?>
        <a href="/merchant-brothers/admin/inquiries/toggle-status.php?id=<?= $id ?>&status=pending&csrf=<?= csrf_token() ?>"
           class="inline-flex items-center gap-2 bg-yellow-100 text-yellow-800 px-4 py-2 rounded-xl font-semibold text-sm hover:bg-yellow-200 transition-colors">
            <i class="fa-solid fa-clock"></i> Mark Pending
        </a>
        <?php else: ?>
        <a href="/merchant-brothers/admin/inquiries/toggle-status.php?id=<?= $id ?>&status=completed&csrf=<?= csrf_token() ?>"
           class="inline-flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-xl font-semibold text-sm hover:bg-green-700 transition-colors">
            <i class="fa-solid fa-check"></i> Mark Completed
        </a>
        <?php endif; ?>

        <a href="/merchant-brothers/admin/inquiries/delete.php?id=<?= $id ?>&csrf=<?= csrf_token() ?>"
           data-confirm-title="Delete RFQ Inquiry?"
           data-confirm-message="Are you sure you want to delete the inquiry from &quot;<?= e($inquiry['full_name']) ?>&quot;? This action cannot be undone."
           data-confirm-label="Delete Inquiry"
           class="btn-delete inline-flex items-center gap-2 bg-red-50 text-red-500 px-4 py-2 rounded-xl font-semibold text-sm hover:bg-red-500 hover:text-white transition-colors">
            <i class="fa-solid fa-trash"></i> Delete
        </a>
    </div>
</div>

<div class="max-w-3xl">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">

        <!-- Sender Info Header -->
        <div class="flex items-start gap-5 mb-8 pb-8 border-b border-gray-100">
            <div class="w-14 h-14 bg-brand-dark rounded-full flex items-center justify-center text-white font-bold text-xl shrink-0">
                <?= strtoupper(substr($inquiry['full_name'], 0, 1)) ?>
            </div>
            <div class="flex-1">
                <div class="flex items-center gap-3">
                    <h3 class="text-xl font-bold text-gray-800"><?= e($inquiry['full_name']) ?></h3>
                    <?php if (($inquiry['status'] ?? 'pending') === 'completed'): ?>
                    <span class="bg-green-100 text-green-700 text-xs font-bold px-2.5 py-1 rounded-full">Completed</span>
                    <?php else: ?>
                    <span class="bg-yellow-100 text-yellow-800 text-xs font-bold px-2.5 py-1 rounded-full">Pending Action</span>
                    <?php endif; ?>
                </div>
                
                <?php if ($inquiry['company']): ?>
                <p class="text-sm text-gray-500 mt-1"><i class="fa-solid fa-building mr-1"></i> <?= e($inquiry['company']) ?></p>
                <?php endif; ?>

                <div class="flex flex-wrap gap-4 mt-3 text-sm text-gray-600">
                    <a href="mailto:<?= e($inquiry['email']) ?>" class="flex items-center gap-1.5 hover:text-brand-dark">
                        <i class="fa-solid fa-envelope text-brand-yellow"></i> <?= e($inquiry['email']) ?>
                    </a>
                    <?php if ($inquiry['phone']): ?>
                    <a href="tel:<?= e($inquiry['phone']) ?>" class="flex items-center gap-1.5 hover:text-brand-dark">
                        <i class="fa-solid fa-phone text-brand-yellow"></i> <?= e($inquiry['phone']) ?>
                    </a>
                    <?php endif; ?>
                </div>

                <?php if ($inquiry['city'] || $inquiry['state'] || $inquiry['country']): ?>
                <p class="text-xs text-gray-400 mt-2">
                    <i class="fa-solid fa-location-dot mr-1"></i> Location: <?= e(implode(', ', array_filter([$inquiry['city'], $inquiry['state'], $inquiry['country']]))) ?>
                </p>
                <?php endif; ?>
            </div>
            <div class="text-right shrink-0">
                <p class="text-xs text-gray-400"><?= fmt_date($inquiry['created_at']) ?></p>
            </div>
        </div>

        <!-- RFQ Specifications -->
        <div class="space-y-6">

            <div class="grid grid-cols-2 gap-4 bg-gray-50 p-5 rounded-xl border border-gray-100">
                <div>
                    <span class="block text-xs font-bold uppercase text-gray-400">Product / Component</span>
                    <span class="font-bold text-brand-dark text-base"><?= e($inquiry['product_name'] ?: $inquiry['parts']) ?></span>
                </div>
                <div>
                    <span class="block text-xs font-bold uppercase text-gray-400">Quantity</span>
                    <span class="font-bold text-brand-dark text-base"><?= (int)($inquiry['quantity'] ?? 1) ?> Units</span>
                </div>
                <div>
                    <span class="block text-xs font-bold uppercase text-gray-400">Category</span>
                    <span class="font-bold text-gray-700 text-sm"><?= e($inquiry['category'] ?? 'N/A') ?></span>
                </div>
                <div>
                    <span class="block text-xs font-bold uppercase text-gray-400">Preferred Contact Method</span>
                    <span class="font-bold text-brand-medium text-sm"><?= e($inquiry['contact_method'] ?? 'Email') ?></span>
                </div>
            </div>

            <?php if (!empty($inquiry['requirements'])): ?>
            <div>
                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Requirement Description &amp; Technical Specs</h4>
                <div class="bg-gray-50 rounded-xl p-5 text-sm text-gray-700 leading-relaxed whitespace-pre-wrap border border-gray-100">
                    <?= e($inquiry['requirements']) ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($inquiry['attachment'])): ?>
            <div>
                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">File Attachment</h4>
                <div class="bg-brand-light/10 border border-brand-light/20 rounded-xl p-4 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid fa-file-pdf text-2xl text-red-500"></i>
                        <div>
                            <p class="text-xs font-bold text-brand-dark"><?= e(basename($inquiry['attachment'])) ?></p>
                            <p class="text-[11px] text-gray-500">Document / Image Attachment</p>
                        </div>
                    </div>
                    <a href="/merchant-brothers/uploads/<?= e($inquiry['attachment']) ?>" download target="_blank"
                       class="bg-brand-medium text-white px-4 py-2 rounded-lg font-bold text-xs hover:bg-brand-dark transition-colors flex items-center gap-2">
                        <i class="fa-solid fa-download"></i> Download File
                    </a>
                </div>
            </div>
            <?php endif; ?>

        </div>

        <!-- Action Bar -->
        <div class="flex flex-wrap gap-3 mt-8 pt-6 border-t border-gray-100">
            <a href="mailto:<?= e($inquiry['email']) ?>?subject=Quotation for <?= urlencode($inquiry['product_name'] ?: 'Industrial Parts') ?> – Merchant Brothers"
               class="inline-flex items-center gap-2 bg-brand-dark text-white px-5 py-2.5 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors">
                <i class="fa-solid fa-reply"></i> Reply via Email
            </a>
            <a href="/merchant-brothers/admin/inquiries/"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> Back to Inquiries
            </a>
        </div>

    </div>
</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
