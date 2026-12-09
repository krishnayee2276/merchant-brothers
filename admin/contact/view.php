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

$stmt = $pdo->prepare('SELECT * FROM contact_messages WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$msg = $stmt->fetch();
if (!$msg) { flash('error', 'Contact message not found.'); header('Location: /merchant-brothers/admin/contact/'); exit; }

// Auto-mark as read when viewed
if (!$msg['is_read']) {
    $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$id]);
    $msg['is_read'] = 1;
}
try { sync_notification_read_by_ref($pdo, 'contact', $id); } catch (\Throwable $ne) {}

$page_title = 'View Contact Message';
$active_nav = 'contact';

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<nav class="flex items-center gap-2 text-sm text-gray-400 mb-6">
    <a href="/merchant-brothers/admin/contact/" class="hover:text-brand-dark">Contact Messages</a>
    <i class="fa-solid fa-chevron-right text-xs"></i>
    <span class="text-gray-700 font-medium">From: <?= e($msg['full_name']) ?></span>
</nav>

<div class="flex items-center justify-between mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Contact Message Detail</h2>
    <div class="flex items-center gap-3">
        <?php if (($msg['reply_status'] ?? 'pending') === 'replied'): ?>
        <a href="/merchant-brothers/admin/contact/toggle-reply.php?id=<?= $id ?>&status=pending&csrf=<?= csrf_token() ?>"
           class="inline-flex items-center gap-2 bg-yellow-100 text-yellow-800 px-4 py-2 rounded-xl font-semibold text-sm hover:bg-yellow-200 transition-colors">
            <i class="fa-solid fa-clock"></i> Mark Pending Reply
        </a>
        <?php else: ?>
        <a href="/merchant-brothers/admin/contact/toggle-reply.php?id=<?= $id ?>&status=replied&csrf=<?= csrf_token() ?>"
           class="inline-flex items-center gap-2 bg-blue-600 text-white px-4 py-2 rounded-xl font-semibold text-sm hover:bg-blue-700 transition-colors">
            <i class="fa-solid fa-check"></i> Mark Replied
        </a>
        <?php endif; ?>

        <a href="/merchant-brothers/admin/contact/delete.php?id=<?= $id ?>&csrf=<?= csrf_token() ?>"
           data-confirm-title="Delete Contact Message?"
           data-confirm-message="Are you sure you want to delete the message from &quot;<?= e($msg['full_name']) ?>&quot;? This action cannot be undone."
           data-confirm-label="Delete Message"
           class="btn-delete inline-flex items-center gap-2 bg-red-50 text-red-500 px-4 py-2 rounded-xl font-semibold text-sm hover:bg-red-500 hover:text-white transition-colors">
            <i class="fa-solid fa-trash"></i> Delete
        </a>
    </div>
</div>

<div class="max-w-3xl">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8">

        <!-- Sender Info Header -->
        <div class="flex items-start gap-5 mb-8 pb-8 border-b border-gray-100">
            <div class="w-14 h-14 bg-brand-medium rounded-full flex items-center justify-center text-white font-bold text-xl shrink-0">
                <?= strtoupper(substr($msg['full_name'], 0, 1)) ?>
            </div>
            <div class="flex-1">
                <div class="flex items-center gap-3">
                    <h3 class="text-xl font-bold text-gray-800"><?= e($msg['full_name']) ?></h3>
                    <?php if (($msg['reply_status'] ?? 'pending') === 'replied'): ?>
                    <span class="bg-blue-100 text-blue-700 text-xs font-bold px-2.5 py-1 rounded-full">Replied</span>
                    <?php else: ?>
                    <span class="bg-gray-100 text-gray-700 text-xs font-bold px-2.5 py-1 rounded-full">Pending Reply</span>
                    <?php endif; ?>
                </div>
                
                <?php if ($msg['company']): ?>
                <p class="text-sm text-gray-500 mt-1"><i class="fa-solid fa-building mr-1"></i> <?= e($msg['company']) ?></p>
                <?php endif; ?>

                <div class="flex flex-wrap gap-4 mt-3 text-sm text-gray-600">
                    <a href="mailto:<?= e($msg['email']) ?>" class="flex items-center gap-1.5 hover:text-brand-dark">
                        <i class="fa-solid fa-envelope text-brand-yellow"></i> <?= e($msg['email']) ?>
                    </a>
                    <?php if ($msg['phone']): ?>
                    <a href="tel:<?= e($msg['phone']) ?>" class="flex items-center gap-1.5 hover:text-brand-dark">
                        <i class="fa-solid fa-phone text-brand-yellow"></i> <?= e($msg['phone']) ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="text-right shrink-0">
                <p class="text-xs text-gray-400"><?= fmt_date($msg['created_at']) ?></p>
            </div>
        </div>

        <!-- Subject & Body -->
        <div class="space-y-6">

            <div>
                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Subject</h4>
                <p class="font-bold text-gray-800 text-base"><?= e($msg['subject'] ?: 'No Subject Specified') ?></p>
            </div>

            <div>
                <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Message Body</h4>
                <div class="bg-gray-50 rounded-xl p-5 text-sm text-gray-700 leading-relaxed whitespace-pre-wrap border border-gray-100">
                    <?= e($msg['message']) ?>
                </div>
            </div>

        </div>

        <!-- Action Bar -->
        <div class="flex flex-wrap gap-3 mt-8 pt-6 border-t border-gray-100">
            <a href="mailto:<?= e($msg['email']) ?>?subject=Re: <?= urlencode($msg['subject'] ?: 'Your Contact Message') ?> – Merchant Brothers"
               class="inline-flex items-center gap-2 bg-brand-dark text-white px-5 py-2.5 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors">
                <i class="fa-solid fa-reply"></i> Reply via Email
            </a>
            <a href="/merchant-brothers/admin/contact/"
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold text-sm border border-gray-200 text-gray-600 hover:bg-gray-50 transition-colors">
                <i class="fa-solid fa-arrow-left"></i> Back to Messages
            </a>
        </div>

    </div>
</div>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
