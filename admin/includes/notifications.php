<?php
/**
 * Admin – Genuine Database-Backed Notifications Helper
 */

function ensure_notifications_table(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `admin_notifications` (
            `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `type`         ENUM('inquiry','contact') NOT NULL,
            `reference_id` INT UNSIGNED NOT NULL,
            `title`        VARCHAR(160) NOT NULL,
            `message`      VARCHAR(255) NOT NULL,
            `is_read`      TINYINT(1) NOT NULL DEFAULT 0,
            `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_notif_unread` (`is_read`, `created_at`),
            KEY `idx_notif_ref` (`type`, `reference_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $checked = true;
}

function create_admin_notification(PDO $pdo, string $type, int $referenceId, string $title, string $message): void
{
    if (!in_array($type, ['inquiry', 'contact'], true) || $referenceId <= 0) {
        return;
    }
    ensure_notifications_table($pdo);
    $cleanTitle = mb_substr(trim($title), 0, 160, 'UTF-8');
    $cleanMsg   = mb_substr(trim($message), 0, 255, 'UTF-8');
    $stmt = $pdo->prepare(
        'INSERT INTO admin_notifications (type, reference_id, title, message, is_read, created_at)
         VALUES (?, ?, ?, ?, 0, NOW())'
    );
    $stmt->execute([$type, $referenceId, $cleanTitle, $cleanMsg]);
}

function get_unread_notifications_count(PDO $pdo): int
{
    ensure_notifications_table($pdo);
    return (int) $pdo->query('SELECT COUNT(*) FROM admin_notifications WHERE is_read = 0')->fetchColumn();
}

function get_recent_notifications(PDO $pdo, int $limit = 8): array
{
    ensure_notifications_table($pdo);
    $limit = max(1, min(50, $limit));
    $stmt = $pdo->prepare(
        "SELECT id, type, reference_id, title, message, is_read, created_at
         FROM admin_notifications
         ORDER BY is_read ASC, created_at DESC, id DESC
         LIMIT $limit"
    );
    $stmt->execute();
    return $stmt->fetchAll();
}

function notification_target_url(string $type, int $referenceId): string
{
    if ($type === 'contact') {
        return '/merchant-brothers/admin/contact/view.php?id=' . $referenceId;
    }
    return '/merchant-brothers/admin/inquiries/view.php?id=' . $referenceId;
}

function sync_notification_read_by_ref(PDO $pdo, string $type, int $referenceId): void
{
    if (!in_array($type, ['inquiry', 'contact'], true) || $referenceId <= 0) {
        return;
    }
    ensure_notifications_table($pdo);
    $stmt = $pdo->prepare('UPDATE admin_notifications SET is_read = 1 WHERE type = ? AND reference_id = ?');
    $stmt->execute([$type, $referenceId]);
}

function delete_notifications_by_ref(PDO $pdo, string $type, int $referenceId): void
{
    if (!in_array($type, ['inquiry', 'contact'], true) || $referenceId <= 0) {
        return;
    }
    ensure_notifications_table($pdo);
    $stmt = $pdo->prepare('DELETE FROM admin_notifications WHERE type = ? AND reference_id = ?');
    $stmt->execute([$type, $referenceId]);
}
