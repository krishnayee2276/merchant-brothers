<?php
/**
 * Merchant Brothers – Global Helper Functions
 */

/**
 * Returns 'active' CSS classes when the given page matches the current page.
 * Used by navbar.php to highlight the active link.
 *
 * @param string $page  e.g. 'index', 'about', 'products', 'contact', 'inquiry'
 * @return string  Tailwind classes for active state
 */
function nav_active(string $page): string
{
    // $GLOBALS['current_page'] is set at the top of each page file
    if (!empty($GLOBALS['current_page']) && $GLOBALS['current_page'] === $page) {
        return 'text-brand-yellow border-b-2 border-brand-yellow';
    }
    return 'hover:text-brand-yellow transition-colors';
}

/**
 * Returns the inquiry-button classes (always styled as CTA pill).
 * If current page is inquiry, add active border.
 */
function inquiry_nav_class(): string
{
    $base = 'bg-brand-yellow text-brand-dark px-6 py-2 rounded-full font-bold hover:bg-white transition-all';
    if (!empty($GLOBALS['current_page']) && $GLOBALS['current_page'] === 'inquiry') {
        $base .= ' ring-2 ring-white';
    }
    return $base;
}

require_once __DIR__ . '/../admin/includes/db.php';

/**
 * Safely escape output.
 */
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Settings helper to fetch dynamic site settings from DB.
 */
function get_setting(string $key, string $default = ''): string
{
    static $cache = [];
    if (!isset($cache[$key])) {
        try {
            $pdo  = getPDO();
            $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
            $stmt->execute([$key]);
            $val = $stmt->fetchColumn();
            $cache[$key] = ($val !== false && $val !== null) ? $val : $default;
        } catch (\Throwable $e) {
            $cache[$key] = $default;
        }
    }
    return $cache[$key];
}

/**
 * Ensures database schema is up-to-date for inquiries and contact messages.
 */
function ensure_schema(): void
{
    static $done = false;
    if ($done) return;
    $done = true;

    try {
        $pdo = getPDO();

        // 1. Create contact_messages table
        $pdo->exec("CREATE TABLE IF NOT EXISTS `contact_messages` (
          `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
          `full_name`    VARCHAR(100)    NOT NULL,
          `company`      VARCHAR(150)    DEFAULT NULL,
          `email`        VARCHAR(150)    NOT NULL,
          `phone`        VARCHAR(30)     DEFAULT NULL,
          `subject`      VARCHAR(200)    DEFAULT NULL,
          `message`      TEXT            NOT NULL,
          `is_read`      TINYINT(1)      NOT NULL DEFAULT 0,
          `reply_status` ENUM('pending', 'replied') NOT NULL DEFAULT 'pending',
          `created_at`   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`),
          KEY `idx_is_read`      (`is_read`),
          KEY `idx_reply_status` (`reply_status`),
          KEY `idx_created_at`   (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        // 2. Add RFQ columns to inquiries table if missing
        $cols = $pdo->query("SHOW COLUMNS FROM `inquiries`")->fetchAll(PDO::FETCH_COLUMN);

        $addCols = [];
        if (!in_array('city', $cols))           $addCols[] = "ADD COLUMN `city` VARCHAR(100) DEFAULT NULL AFTER `phone`";
        if (!in_array('state', $cols))          $addCols[] = "ADD COLUMN `state` VARCHAR(100) DEFAULT NULL AFTER `city`";
        if (!in_array('country', $cols))        $addCols[] = "ADD COLUMN `country` VARCHAR(100) DEFAULT NULL AFTER `state`";
        if (!in_array('product_name', $cols))   $addCols[] = "ADD COLUMN `product_name` VARCHAR(200) DEFAULT NULL AFTER `category`";
        if (!in_array('quantity', $cols))       $addCols[] = "ADD COLUMN `quantity` INT UNSIGNED DEFAULT 1 AFTER `product_name`";
        if (!in_array('attachment', $cols))     $addCols[] = "ADD COLUMN `attachment` VARCHAR(255) DEFAULT NULL AFTER `requirements`";
        if (!in_array('contact_method', $cols)) $addCols[] = "ADD COLUMN `contact_method` VARCHAR(50) DEFAULT 'Email' AFTER `attachment`";
        if (!in_array('status', $cols))         $addCols[] = "ADD COLUMN `status` ENUM('pending', 'completed') NOT NULL DEFAULT 'pending' AFTER `contact_method`";

        if (!empty($addCols)) {
            $pdo->exec("ALTER TABLE `inquiries` " . implode(', ', $addCols));
        }

        // 3. Create industries table for "WE ARE DEALING WITH" section
        $pdo->exec("CREATE TABLE IF NOT EXISTS `industries` (
          `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
          `name`        VARCHAR(120) NOT NULL,
          `description` TEXT DEFAULT NULL,
          `status`      ENUM('active','inactive') NOT NULL DEFAULT 'active',
          `sort_order`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
          `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

        // Seed 7 industries if empty
        $indCount = (int)$pdo->query("SELECT COUNT(*) FROM industries")->fetchColumn();
        if ($indCount === 0) {
            $pdo->exec("INSERT INTO `industries` (`name`, `description`, `sort_order`) VALUES
            ('Agriculture', 'Supplies for agricultural machinery, irrigation systems, and harvesting equipment.', 1),
            ('Automobile', 'Components for automotive manufacturing plants, assembly lines, and spares.', 2),
            ('Sanitaryware', 'Specialized spares for sanitaryware manufacturing and processing machinery.', 3),
            ('Glass Manufacturing', 'High-temperature and heavy-duty components for glass production lines.', 4),
            ('Chemical Industry', 'Chemical-resistant valves, seals, pumps, and fluid handling spares.', 5),
            ('Rubber Spare Manufacturer', 'Machinery spares for rubber processing, molding, and compounding units.', 6),
            ('Packaging Material', 'Heavy-duty packaging machinery components and material handling solutions.', 7)");
        }
    } catch (\Throwable $t) {
        // Schema check failed silently to prevent output distortion
    }
}

/**
 * Helper to check if a document exists in assets/docs/
 */
function doc_exists(string $filename): bool
{
    $path = __DIR__ . '/../assets/docs/' . ltrim($filename, '/');
    return file_exists($path);
}

/**
 * Resolves a stored product image path to a web-accessible URL without duplicating 'uploads/'.
 */
function product_image_url(?string $imagePath): string
{
    $fallback = '/merchant-brothers/assets/images/placeholder.svg';
    $path = str_replace('\\', '/', trim((string)$imagePath));
    if ($path === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $path)) {
        return e($path);
    }
    // Handle relative asset paths (e.g., ../assets/images/placeholder.svg or assets/...)
    if (preg_match('#^(?:\.\./)+assets/(.+)$#', $path, $m) || preg_match('#^/?assets/(.+)$#', $path, $m)) {
        $assetRel = $m[1];
        if (!str_contains($assetRel, '..') && is_file(__DIR__ . '/../assets/' . $assetRel)) {
            return '/merchant-brothers/assets/' . e($assetRel);
        }
        return $fallback;
    }
    $path = ltrim($path, '/');
    if (strpos($path, 'merchant-brothers/') === 0) {
        $path = substr($path, strlen('merchant-brothers/'));
    }
    if (strpos($path, 'uploads/') === 0) {
        $path = substr($path, strlen('uploads/'));
    }
    if (str_contains($path, '..') || !is_file(__DIR__ . '/../uploads/' . $path)) {
        return $fallback;
    }
    return '/merchant-brothers/uploads/' . e($path);
}

/**
 * Returns the minimum bulk order quantity (MOQ) if a product is restricted to bulk orders only, or 0 otherwise.
 */
function product_bulk_moq(int $productId = 0, string $partNumber = '', string $slug = '', string $productName = ''): int
{
    $normPart = strtoupper(trim($partNumber));
    $normSlug = strtolower(trim($slug));
    $normName = strtolower(trim($productName));

    if (
        $productId === 170 ||
        $normPart === 'SCR-25X6MM' ||
        $normSlug === 'fastener-screw-1-25-6-mm' ||
        strpos($normName, 'fastener screw 1"') !== false ||
        strpos($normName, 'scr-25x6mm') !== false
    ) {
        return 50;
    }

    return 0;
}

// Automatically ensure schema on load
ensure_schema();

