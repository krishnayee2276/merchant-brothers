<?php
/**
 * Admin – Global Helpers & Utilities
 */

/* ── Output escaping ──────────────────────────────────────── */
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ── Flash messages ───────────────────────────────────────── */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function render_flash(): string
{
    $flash = get_flash();
    if (!$flash) return '';

    $type = in_array($flash['type'] ?? '', ['success', 'error', 'warning', 'info'], true)
        ? $flash['type']
        : 'info';

    return '<div data-mb-flash-type="' . e($type) . '" data-mb-flash-message="' . e((string) ($flash['message'] ?? '')) . '" class="hidden" aria-hidden="true"></div>';
}

/* ── Slug generator ───────────────────────────────────────── */
function slugify(string $text): string
{
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^\w\s-]/u', '', $text);
    $text = preg_replace('/[\s_]+/', '-', $text);
    $text = trim($text, '-');
    return $text ?: 'item';
}

/**
 * Generate a unique slug for a table (checks DB for duplicates).
 */
function unique_slug(string $text, string $table, int $excludeId = 0): string
{
    $pdo  = getPDO();
    $base = slugify($text);
    $slug = $base;
    $i    = 1;
    while (true) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM `$table` WHERE slug = ? AND id != ?"
        );
        $stmt->execute([$slug, $excludeId]);
        if ($stmt->fetchColumn() == 0) break;
        $slug = $base . '-' . $i++;
    }
    return $slug;
}

/* ── Image upload ─────────────────────────────────────────── */
define('UPLOAD_BASE', dirname(__DIR__, 2) . '/uploads/');

function handle_upload(string $fileKey, string $subDir): string|false
{
    if (empty($_FILES[$fileKey]['tmp_name'])) return false;

    $file     = $_FILES[$fileKey];
    $allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowed, true)) {
        flash('error', 'Invalid file type. Only JPG, PNG, GIF, WEBP, and PDF allowed.');
        return false;
    }

    if ($file['size'] > 5 * 1024 * 1024) { // 5 MB limit
        flash('error', 'File is too large. Maximum size is 5 MB.');
        return false;
    }

    $ext      = match($mimeType) {
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/gif'       => 'gif',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    };
    $filename = uniqid('mb_', true) . '.' . $ext;
    $destDir  = UPLOAD_BASE . $subDir . '/';

    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }

    $dest = $destDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        flash('error', 'File upload failed. Check folder permissions.');
        return false;
    }

    return $subDir . '/' . $filename;  // relative path stored in DB
}

/**
 * Delete an old upload file safely.
 */
function delete_upload(?string $relativePath): void
{
    if (empty($relativePath) || str_contains($relativePath, '..') || str_starts_with($relativePath, '/')) return;
    $base = realpath(UPLOAD_BASE);
    $full = realpath(UPLOAD_BASE . $relativePath);
    if ($base !== false && $full !== false && str_starts_with($full, $base . DIRECTORY_SEPARATOR) && is_file($full)) {
        @unlink($full);
    }
}

/* ── Pagination helper ────────────────────────────────────── */
function paginate(int $total, int $perPage, int $currentPage): array
{
    $totalPages  = (int) ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, max(1, $totalPages)));
    $offset      = ($currentPage - 1) * $perPage;

    return [
        'total'        => $total,
        'per_page'     => $perPage,
        'current_page' => $currentPage,
        'total_pages'  => $totalPages,
        'offset'       => $offset,
    ];
}

function render_pagination(array $pag, string $baseUrl): string
{
    if ($pag['total_pages'] <= 1) return '';

    $html    = '<div class="flex items-center justify-between mt-6">';
    $html   .= '<p class="text-sm text-gray-500">Showing ' .
               (($pag['current_page'] - 1) * $pag['per_page'] + 1) .
               '–' . min($pag['current_page'] * $pag['per_page'], $pag['total']) .
               ' of ' . $pag['total'] . '</p>';
    $html   .= '<div class="flex gap-1">';

    $sep = str_contains($baseUrl, '?') ? '&' : '?';

    for ($i = 1; $i <= $pag['total_pages']; $i++) {
        $active = $i === $pag['current_page']
            ? 'bg-[#164A41] text-white'
            : 'bg-white text-gray-600 hover:bg-gray-100 border border-gray-200';
        $html .= '<a href="' . e($baseUrl . $sep . 'page=' . $i) . '"
                     class="w-9 h-9 flex items-center justify-center rounded-lg text-sm font-medium ' . $active . '">' . $i . '</a>';
    }

    $html .= '</div></div>';
    return $html;
}

/* ── Settings helper ──────────────────────────────────────── */
function get_setting(string $key, string $default = ''): string
{
    static $cache = [];
    if (!isset($cache[$key])) {
        $pdo  = getPDO();
        $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $cache[$key] = $stmt->fetchColumn() ?: $default;
    }
    return $cache[$key];
}

/* ── Date formatting ──────────────────────────────────────── */
function fmt_date(string $datetime): string
{
    return date('d M Y, h:i A', strtotime($datetime));
}
