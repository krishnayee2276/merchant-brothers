<?php
require_once dirname(__DIR__, 2) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
admin_session_start();
require_auth();

$pdo        = getPDO();
$page_title = 'Website Settings';
$active_nav = 'settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(true);

    $setting_keys = [
        'site_name', 'site_email', 'site_phone', 'site_address',
        'social_instagram', 'social_linkedin', 'social_twitter', 'social_facebook'
    ];

    foreach ($setting_keys as $key) {
        $val = trim($_POST[$key] ?? '');
        $stmt = $pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $stmt->execute([$key, $val]);
    }

    // Handle Logo Upload
    if (!empty($_FILES['site_logo']['tmp_name'])) {
        $logo = handle_upload('site_logo', 'logos');
        if ($logo) {
            $oldLogo = get_setting('site_logo');
            delete_upload($oldLogo);
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES ("site_logo", ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            $stmt->execute([$logo]);
        }
    }

    // Handle Favicon Upload
    if (!empty($_FILES['site_favicon']['tmp_name'])) {
        $fav = handle_upload('site_favicon', 'logos');
        if ($fav) {
            $oldFav = get_setting('site_favicon');
            delete_upload($oldFav);
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES ("site_favicon", ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            $stmt->execute([$fav]);
        }
    }

    // Handle Company Profile Upload
    if (!empty($_FILES['company_profile']['tmp_name'])) {
        $prof = handle_upload('company_profile', 'docs');
        if ($prof) {
            $oldProf = get_setting('company_profile');
            delete_upload($oldProf);
            $stmt = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES ("company_profile", ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
            $stmt->execute([$prof]);
        }
    }

    flash('success', 'Website settings updated successfully.');
    csrf_regenerate();
    header('Location: /merchant-brothers/admin/settings/');
    exit;
}

$site_name        = get_setting('site_name', 'Merchant Brothers');
$site_email       = get_setting('site_email', 'info.merchantbrothers@gmail.com');
$site_phone       = get_setting('site_phone', '8128464275');
$site_address     = get_setting('site_address', 'FF-23, Kanku Complex, Modhera Road, Mehsana - 384002');
$site_logo        = get_setting('site_logo');
$site_favicon     = get_setting('site_favicon');
$company_profile  = get_setting('company_profile');
$social_instagram = get_setting('social_instagram');
$social_linkedin  = get_setting('social_linkedin');
$social_twitter   = get_setting('social_twitter');
$social_facebook  = get_setting('social_facebook');

require_once dirname(__DIR__) . '/components/header.php';
require_once dirname(__DIR__) . '/components/sidebar.php';
?>

<div id="flash-message"><?= render_flash() ?></div>

<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-800">Website Settings</h2>
    <p class="text-sm text-gray-500 mt-1">Manage global site branding, contact details, logos, company profile, and social links.</p>
</div>

<form method="POST" action="" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- Main Form -->
        <div class="lg:col-span-2 space-y-6">

            <!-- General Details -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-5 pb-3 border-b border-gray-100 flex items-center gap-2">
                    <i class="fa-solid fa-building text-brand-dark"></i> Company Information
                </h3>
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Company Name</label>
                        <input type="text" name="site_name" value="<?= e($site_name) ?>" class="admin-input">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Contact Email</label>
                            <input type="email" name="site_email" value="<?= e($site_email) ?>" class="admin-input">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">Contact Phone</label>
                            <input type="text" name="site_phone" value="<?= e($site_phone) ?>" class="admin-input">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Office Address</label>
                        <textarea name="site_address" rows="3" class="admin-input resize-none"><?= e($site_address) ?></textarea>
                    </div>
                </div>
            </div>

            <!-- Social Links -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-5 pb-3 border-b border-gray-100 flex items-center gap-2">
                    <i class="fa-solid fa-share-nodes text-brand-dark"></i> Social Media Links
                </h3>
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Instagram URL</label>
                        <div class="relative">
                            <i class="fa-brands fa-instagram absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="url" name="social_instagram" value="<?= e($social_instagram) ?>"
                                   placeholder="https://instagram.com/merch_antbrothers" class="admin-input pl-10">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">LinkedIn URL</label>
                        <div class="relative">
                            <i class="fa-brands fa-linkedin absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="url" name="social_linkedin" value="<?= e($social_linkedin) ?>"
                                   placeholder="https://linkedin.com/company/merchantbrothers" class="admin-input pl-10">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Twitter / X URL</label>
                        <div class="relative">
                            <i class="fa-brands fa-twitter absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="url" name="social_twitter" value="<?= e($social_twitter) ?>"
                                   placeholder="https://twitter.com/merchantbrothers" class="admin-input pl-10">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-700 mb-2">Facebook URL</label>
                        <div class="relative">
                            <i class="fa-brands fa-facebook absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400"></i>
                            <input type="url" name="social_facebook" value="<?= e($social_facebook) ?>"
                                   placeholder="https://facebook.com/merchantbrothers" class="admin-input pl-10">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="bg-brand-dark text-white px-8 py-3.5 rounded-xl font-semibold text-sm hover:bg-brand-medium transition-colors shadow-sm">
                    <i class="fa-solid fa-floppy-disk mr-2"></i>Save All Settings
                </button>
            </div>

        </div>

        <!-- Sidebar - Branding & Document Uploads -->
        <div class="space-y-6">

            <!-- Logo Upload -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-4 pb-3 border-b border-gray-100 flex items-center gap-2">
                    <i class="fa-solid fa-image text-brand-dark"></i> Website Logo
                </h3>
                <?php if ($site_logo): ?>
                <div class="mb-4 p-3 bg-gray-50 rounded-xl border border-gray-100 text-center">
                    <img src="/merchant-brothers/uploads/<?= e($site_logo) ?>" class="h-12 object-contain mx-auto">
                    <p class="text-[11px] text-gray-400 mt-2">Current Logo</p>
                </div>
                <?php endif; ?>
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 text-center hover:border-brand-medium transition-colors">
                    <img id="logo-preview" src="#" class="h-12 object-contain mx-auto mb-2 hidden">
                    <p class="text-xs text-gray-400 mb-2">Upload new logo (PNG, SVG, WEBP)</p>
                    <label class="cursor-pointer inline-block bg-brand-dark text-white text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-brand-medium transition-colors">
                        Choose Logo File
                        <input type="file" name="site_logo" accept="image/*" class="hidden image-input" data-preview="logo-preview">
                    </label>
                </div>
            </div>

            <!-- Favicon Upload -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-4 pb-3 border-b border-gray-100 flex items-center gap-2">
                    <i class="fa-solid fa-icons text-brand-dark"></i> Favicon
                </h3>
                <?php if ($site_favicon): ?>
                <div class="mb-4 p-3 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-center gap-3">
                    <img src="/merchant-brothers/uploads/<?= e($site_favicon) ?>" class="w-8 h-8 object-contain">
                    <span class="text-xs text-gray-500 font-medium">Current Favicon</span>
                </div>
                <?php endif; ?>
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 text-center hover:border-brand-medium transition-colors">
                    <img id="fav-preview" src="#" class="w-8 h-8 object-contain mx-auto mb-2 hidden">
                    <p class="text-xs text-gray-400 mb-2">Square image (PNG, ICO, 32x32)</p>
                    <label class="cursor-pointer inline-block bg-gray-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-brand-medium transition-colors">
                        Choose Favicon
                        <input type="file" name="site_favicon" accept="image/*" class="hidden image-input" data-preview="fav-preview">
                    </label>
                </div>
            </div>

            <!-- Company Profile Document Upload -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h3 class="font-bold text-gray-700 mb-4 pb-3 border-b border-gray-100 flex items-center gap-2">
                    <i class="fa-solid fa-file-pdf text-brand-dark"></i> Company Profile (PDF)
                </h3>
                <?php if ($company_profile): ?>
                <div class="mb-4 p-3 bg-gray-50 rounded-xl border border-gray-100 flex items-center justify-between">
                    <span class="text-xs text-gray-600 font-medium truncate max-w-[180px]"><?= e($company_profile) ?></span>
                    <a href="/merchant-brothers/uploads/<?= e($company_profile) ?>" target="_blank" class="text-xs text-brand-medium hover:underline font-semibold">View</a>
                </div>
                <?php endif; ?>
                <div class="border-2 border-dashed border-gray-200 rounded-xl p-4 text-center hover:border-brand-medium transition-colors">
                    <p class="text-xs text-gray-400 mb-2">Upload Company Profile PDF</p>
                    <label class="cursor-pointer inline-block bg-brand-dark text-white text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-brand-medium transition-colors">
                        Choose PDF File
                        <input type="file" name="company_profile" accept=".pdf" class="hidden">
                    </label>
                </div>
            </div>

        </div>

    </div>
</form>

<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
