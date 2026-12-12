<?php
$current_page = 'inquiry';
$page_title   = 'Request a Quote (RFQ) – B2B Industrial Parts';
$page_desc    = 'Submit an online Request for Quote (RFQ) to Merchant Brothers. Get fast pricing quotes for industrial automation PLCs, electrical drives, and machinery parts.';
$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Request Quote', 'url' => '/inquiry.php']
];

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/admin/includes/csrf.php';
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
csrf_ensure_session();

$success_msg = '';
$error_msg   = '';

// ── Auto Prefill RFQ Flow ──────────────────────────────────
$prefill_part    = trim($_GET['part'] ?? '');
$prefill_product = trim($_GET['product'] ?? '');
$prefill_cat     = trim($_GET['category'] ?? '');
$prefill_brand   = trim($_GET['brand'] ?? '');
$prefill_qty     = max(1, (int)($_GET['qty'] ?? 1));

$prod_name_val = '';
if ($prefill_product !== '') {
    $prod_name_val = $prefill_product;
    if ($prefill_brand !== '' && strpos($prefill_product, $prefill_brand) === false) {
        $prod_name_val .= ' (' . $prefill_brand . ')';
    }
    if ($prefill_part !== '' && strpos($prod_name_val, $prefill_part) === false) {
        $prod_name_val .= ' - Part #: ' . $prefill_part;
    }
} elseif ($prefill_part !== '') {
    $prod_name_val = 'Part/Model: ' . $prefill_part;
}

$active_bulk_moq = product_bulk_moq(0, $prefill_part, '', $prod_name_val);
if ($active_bulk_moq > 0 && $prefill_qty < $active_bulk_moq) {
    $prefill_qty = $active_bulk_moq;
}

$formData = [
    'full_name'      => '',
    'company'        => '',
    'email'          => '',
    'phone'          => '',
    'city'           => '',
    'state'          => '',
    'country'        => '',
    'category'       => $prefill_cat !== '' ? ucfirst($prefill_cat) : 'Automation',
    'product_name'   => $prod_name_val,
    'quantity'       => $prefill_qty,
    'requirements'   => '',
    'contact_method' => 'Email'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $now = time();
    if (!csrf_verify()) {
        $error_msg = 'Security token invalid or expired. Please try submitting again.';
    } elseif (!empty($_SESSION['inquiry_last_submit']) && ($now - (int)$_SESSION['inquiry_last_submit']) < 5) {
        $error_msg = 'Please wait a few seconds before submitting another quote request.';
    } else {
        $cleanSingle = fn(string $v, int $max = 150) => trim(mb_substr(preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $v), 0, $max, 'UTF-8'));
        $formData['full_name']      = $cleanSingle((string)($_POST['full_name'] ?? ''), 100);
        $formData['company']        = $cleanSingle((string)($_POST['company'] ?? ''), 150);
        $formData['email']          = $cleanSingle((string)($_POST['email'] ?? ''), 150);
        $formData['phone']          = $cleanSingle((string)($_POST['phone'] ?? ''), 30);
        $formData['city']           = $cleanSingle((string)($_POST['city'] ?? ''), 100);
        $formData['state']          = $cleanSingle((string)($_POST['state'] ?? ''), 100);
        $formData['country']        = $cleanSingle((string)($_POST['country'] ?? ''), 100);
        $formData['category']       = $cleanSingle((string)($_POST['category'] ?? 'Automation'), 100);
        $formData['product_name']   = $cleanSingle((string)($_POST['product_name'] ?? ($_POST['parts'] ?? '')), 200);
        $rawQty                     = (int)($_POST['quantity'] ?? 0);
        $active_bulk_moq            = product_bulk_moq(0, $prefill_part, '', $formData['product_name']);
        $formData['quantity']       = max(1, min(1000000, $rawQty));
        $formData['requirements']   = trim(mb_substr((string)($_POST['requirements'] ?? ''), 0, 3000, 'UTF-8'));
        $rawContactMethod           = $cleanSingle((string)($_POST['contact_method'] ?? 'Email'), 30);
        $formData['contact_method'] = in_array($rawContactMethod, ['Email', 'Phone', 'WhatsApp'], true) ? $rawContactMethod : 'Email';

        if (empty($formData['full_name']) || empty($formData['email']) || empty($formData['product_name'])) {
            $error_msg = 'Please fill in all required fields: Name, Email, and Product Name / Part Number.';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'Please enter a valid email address.';
        } elseif ($active_bulk_moq > 0 && $rawQty < $active_bulk_moq) {
            $error_msg = "Available for Bulk Orders Only. Minimum Order Quantity (MOQ) Required: {$active_bulk_moq} units for Fastener Screw 1\" (25 × 6 mm).";
        } else {
            // File Upload Validation & Processing
            $attachmentFilename = null;
            if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
                $file = $_FILES['attachment'];

                if ($file['error'] !== UPLOAD_ERR_OK) {
                    $error_msg = 'An error occurred during file upload. Code: ' . $file['error'];
                } elseif ($file['size'] > 10 * 1024 * 1024) { // 10MB Limit
                    $error_msg = 'File size exceeds maximum limit of 10MB.';
                } else {
                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                    $allowedExts = ['pdf', 'doc', 'docx', 'png', 'jpg', 'jpeg'];
                    $allowedMimes = [
                        'application/pdf', 'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/zip', 'application/x-ole-storage',
                        'image/png', 'image/jpeg'
                    ];
                    $finfo = function_exists('finfo_open') ? @finfo_open(FILEINFO_MIME_TYPE) : false;
                    $mime  = $finfo ? (string)@finfo_file($finfo, $file['tmp_name']) : '';
                    if ($finfo) { @finfo_close($finfo); }
                    if (!in_array($ext, $allowedExts, true) || ($mime !== '' && !in_array($mime, $allowedMimes, true))) {
                        $error_msg = 'Invalid file type. Allowed formats: PDF, DOC, DOCX, PNG, JPG, JPEG.';
                    } else {
                        $targetDir = __DIR__ . '/uploads/inquiries/';
                        if (!is_dir($targetDir)) {
                            @mkdir($targetDir, 0755, true);
                        }
                        $secureName = 'inquiry_' . time() . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                        $targetPath = $targetDir . $secureName;

                        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                            $attachmentFilename = 'inquiries/' . $secureName;
                        } else {
                            $error_msg = 'Failed to save uploaded file. Please try again.';
                        }
                    }
                }
            }

            if (empty($error_msg)) {
                try {
                    $pdo = getPDO();
                    $stmt = $pdo->prepare(
                        'INSERT INTO inquiries (
                            full_name, company, email, phone, city, state, country,
                            category, product_name, parts, quantity, requirements, attachment, contact_method, status, is_read, created_at
                         ) VALUES (
                            ?, ?, ?, ?, ?, ?, ?,
                            ?, ?, ?, ?, ?, ?, ?, "pending", 0, NOW()
                         )'
                    );
                    $stmt->execute([
                        $formData['full_name'],
                        $formData['company'],
                        $formData['email'],
                        $formData['phone'],
                        $formData['city'],
                        $formData['state'],
                        $formData['country'],
                        $formData['category'],
                        $formData['product_name'],
                        $formData['product_name'],
                        $formData['quantity'],
                        $formData['requirements'],
                        $attachmentFilename,
                        $formData['contact_method']
                    ]);
                    $newInquiryId = (int) $pdo->lastInsertId();

                    try {
                        require_once __DIR__ . '/admin/includes/notifications.php';
                        $senderInfo = $formData['full_name'] . ($formData['company'] !== '' ? ' (' . $formData['company'] . ')' : '');
                        create_admin_notification(
                            $pdo,
                            'inquiry',
                            $newInquiryId,
                            'New RFQ Inquiry: ' . $formData['product_name'],
                            $senderInfo . ' • Qty: ' . $formData['quantity']
                        );
                    } catch (\Throwable $ne) {}

                    // Send Notifications
                    $adminEmail = get_setting('site_email', 'info.merchantbrothers@gmail.com');

                    // Admin Alert Email
                    $adminSubject = "New RFQ Inquiry: " . $formData['product_name'];
                    $adminBody = "A new quote request has been submitted on the website:\n\n" .
                                 "Name: {$formData['full_name']}\n" .
                                 "Company: {$formData['company']}\n" .
                                 "Email: {$formData['email']}\n" .
                                 "Phone: {$formData['phone']}\n" .
                                 "Location: {$formData['city']}, {$formData['state']}, {$formData['country']}\n" .
                                 "Category: {$formData['category']}\n" .
                                 "Product/Part: {$formData['product_name']}\n" .
                                 "Quantity: {$formData['quantity']}\n" .
                                 "Preferred Contact: {$formData['contact_method']}\n" .
                                 "Attachment: " . ($attachmentFilename ? "Attached" : "None") . "\n\n" .
                                 "Requirements:\n{$formData['requirements']}";
                    $adminRecipients = array_values(array_unique(array_filter([
                        'info.merchantbrothers@gmail.com',
                        $adminEmail,
                    ])));
                    foreach ($adminRecipients as $rcpt) {
                        send_email($rcpt, $adminSubject, $adminBody, $formData['full_name'] . ' (RFQ)', $formData['email']);
                    }

                    // Customer Receipt Email
                    $custSubject = "Quote Request Received - Merchant Brothers";
                    $custBody = "Dear {$formData['full_name']},\n\n" .
                                "Thank you for submitting your Request for Quotation (RFQ) for '{$formData['product_name']}'.\n" .
                                "Our sales engineering team is reviewing your requirements and will send you a formal quotation via {$formData['contact_method']} within 24 hours.\n\n" .
                                "Reference Details:\n" .
                                "- Product: {$formData['product_name']}\n" .
                                "- Quantity: {$formData['quantity']}\n\n" .
                                "Best regards,\nMerchant Brothers Industrial Supply";
                    send_email($formData['email'], $custSubject, $custBody, 'Merchant Brothers', 'info.merchantbrothers@gmail.com');

                    $_SESSION['inquiry_last_submit'] = time();
                    csrf_regenerate();
                    $success_msg = 'Thank you! Your quote request has been submitted successfully. Our engineering team will contact you within 24 hours.';
                    $formData = [
                        'full_name' => '', 'company' => '', 'email' => '', 'phone' => '',
                        'city' => '', 'state' => '', 'country' => '', 'category' => 'Automation',
                        'product_name' => '', 'quantity' => 1, 'requirements' => '', 'contact_method' => 'Email'
                    ];
                } catch (\Throwable $e) {
                    $error_msg = 'An error occurred while saving your quote request. Please try again.';
                }
            }
        }
    }
}

// Fetch active categories for dropdown/pills
$inq_categories = [];
try {
    $inq_categories = getPDO()->query("SELECT name FROM categories WHERE status = 'active' ORDER BY sort_order ASC, name ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (\Throwable $t) {}
if (empty($inq_categories)) {
    $inq_categories = ['Automation', 'Electrical', 'Pneumatics', 'Mechanical', 'Consumable', 'Other'];
}

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

    <!-- ═══════════════════════════════════════════════
         INQUIRY / RFQ PAGE
         ═══════════════════════════════════════════════ -->
    <main class="pt-32 pb-24 bg-gray-50 font-sans">
        <div class="container mx-auto px-6">
            <div class="max-w-5xl mx-auto">

                <div class="text-center mb-14 reveal-fade-up">
                    <span class="inline-block px-3 py-1 rounded-full bg-brand-medium/10 text-brand-medium text-xs font-subheading uppercase tracking-widest mb-3">
                        B2B Procurement System
                    </span>
                    <h1 class="text-4xl sm:text-5xl font-heading font-extrabold text-brand-dark mb-4">Request for Quotation (RFQ)</h1>
                    <p class="text-gray-600 text-base max-w-2xl mx-auto font-subheading">
                        Provide us with your technical specs or part numbers. Our engineers will prepare a formal B2B quotation within 24 hours.
                    </p>
                </div>

                <?php if (!empty($success_msg)): ?>
                <div class="mb-8 p-6 bg-green-50 border-l-4 border-green-500 rounded-2xl text-green-800 font-subheading text-sm font-medium shadow-sm flex items-center gap-4">
                    <i class="fa-solid fa-circle-check text-2xl text-green-600 shrink-0"></i>
                    <span><?= e($success_msg) ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($error_msg)): ?>
                <div class="mb-8 p-6 bg-red-50 border-l-4 border-red-500 rounded-2xl text-red-800 font-subheading text-sm font-medium shadow-sm flex items-center gap-4">
                    <i class="fa-solid fa-circle-xmark text-2xl text-red-600 shrink-0"></i>
                    <span><?= e($error_msg) ?></span>
                </div>
                <?php endif; ?>

                <div class="bg-white rounded-3xl shadow-xl border border-gray-200/70 overflow-hidden reveal-fade-up stagger-1">
                    <div class="flex flex-col lg:flex-row">

                        <!-- Sidebar Benefits -->
                        <div class="lg:w-1/3 bg-brand-dark p-10 text-white flex flex-col justify-between">
                            <div>
                                <h3 class="text-2xl font-heading font-bold mb-8 text-brand-yellow">Why Partner With Us?</h3>
                                <ul class="space-y-8 font-subheading">
                                    <li class="flex items-start space-x-4">
                                        <div class="text-brand-yellow shrink-0 mt-1"><i class="fa-solid fa-certificate text-xl"></i></div>
                                        <div>
                                            <h4 class="font-bold text-sm text-white">Authentic OEM Supply</h4>
                                            <p class="text-xs text-brand-light/70 mt-0.5">100% genuine factory-sealed industrial components.</p>
                                        </div>
                                    </li>
                                    <li class="flex items-start space-x-4">
                                        <div class="text-brand-yellow shrink-0 mt-1"><i class="fa-solid fa-truck-fast text-xl"></i></div>
                                        <div>
                                            <h4 class="font-bold text-sm text-white">Global Dispatch</h4>
                                            <p class="text-xs text-brand-light/70 mt-0.5">Fast logistical dispatch for emergency repairs.</p>
                                        </div>
                                    </li>
                                    <li class="flex items-start space-x-4">
                                        <div class="text-brand-yellow shrink-0 mt-1"><i class="fa-solid fa-headset text-xl"></i></div>
                                        <div>
                                            <h4 class="font-bold text-sm text-white">Technical Matching</h4>
                                            <p class="text-xs text-brand-light/70 mt-0.5">Dedicated engineers to assist spec matching.</p>
                                        </div>
                                    </li>
                                </ul>
                            </div>

                            <div class="mt-12 p-6 bg-white/5 rounded-2xl border border-white/10">
                                <p class="text-xs italic text-brand-light/80 leading-relaxed font-body">"Merchant Brothers delivered hard-to-find automation parts within 48 hours for our Mehsana manufacturing facility."</p>
                                <div class="mt-4 flex items-center space-x-3">
                                    <div class="w-8 h-8 rounded-full bg-brand-yellow text-brand-dark font-bold flex items-center justify-center text-xs">
                                        HN
                                    </div>
                                    <span class="text-xs font-bold text-white font-subheading">Hardik Nayi, Technical Operations</span>
                                </div>
                            </div>
                        </div>

                        <!-- Form Area -->
                        <div class="lg:w-2/3 p-8 lg:p-12">
                            <form action="" method="POST" enctype="multipart/form-data" class="space-y-6" id="rfq-form">
                                <?= csrf_field() ?>

                                <!-- Contact Person Details -->
                                <h4 class="text-xs font-bold text-brand-medium uppercase tracking-widest border-b border-gray-100 pb-2 font-subheading">
                                    1. Client Contact Details
                                </h4>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-name">
                                            Full Name <span class="text-red-500">*</span>
                                        </label>
                                        <input id="inq-name" type="text" name="full_name" required value="<?= e($formData['full_name']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none"
                                               placeholder="John Doe">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-company">
                                            Company Name
                                        </label>
                                        <input id="inq-company" type="text" name="company" value="<?= e($formData['company']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none"
                                               placeholder="E.g. Siemens / Industrial Plant">
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-email">
                                            Email Address <span class="text-red-500">*</span>
                                        </label>
                                        <input id="inq-email" type="email" name="email" required value="<?= e($formData['email']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none"
                                               placeholder="name@company.com">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-phone">
                                            Mobile / Phone Number
                                        </label>
                                        <input id="inq-phone" type="tel" name="phone" value="<?= e($formData['phone']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none"
                                               placeholder="+91 81284 64275">
                                    </div>
                                </div>

                                <!-- Location Details -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-city">City</label>
                                        <input id="inq-city" type="text" name="city" value="<?= e($formData['city']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none" placeholder="Mehsana">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-state">State</label>
                                        <input id="inq-state" type="text" name="state" value="<?= e($formData['state']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none" placeholder="Gujarat">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-country">Country</label>
                                        <input id="inq-country" type="text" name="country" value="<?= e($formData['country']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none" placeholder="India">
                                    </div>
                                </div>

                                <!-- Product Details -->
                                <h4 class="text-xs font-bold text-brand-medium uppercase tracking-widest border-b border-gray-100 pb-2 pt-4 font-subheading">
                                    2. Component &amp; RFQ Specifications
                                </h4>

                                <!-- Category Pills -->
                                <div class="space-y-3">
                                    <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading">Select Category</label>
                                    <input type="hidden" name="category" id="inq-category" value="<?= e($formData['category']) ?>">
                                    <div class="flex flex-wrap gap-2">
                                        <?php foreach ($inq_categories as $idx => $cName): ?>
                                        <?php $isSelected = (strcasecmp($formData['category'], $cName) === 0) || ($idx === 0 && empty($formData['category'])); ?>
                                        <button type="button" data-category="<?= e($cName) ?>"
                                                class="category-pill px-4 py-2 rounded-full border text-xs font-btn font-semibold transition-all <?= $isSelected ? 'bg-brand-dark text-white border-brand-dark shadow-sm' : 'bg-gray-50 border-gray-200 text-gray-700 hover:border-brand-dark' ?>">
                                            <?= e($cName) ?>
                                        </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <div class="md:col-span-2 space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-prod">
                                            Product Name / Part Number <span class="text-red-500">*</span>
                                        </label>
                                        <input id="inq-prod" type="text" name="product_name" required value="<?= e($formData['product_name']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none"
                                               placeholder="E.g. Siemens S7-1200 PLC / MB-PART-102">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-qty">
                                            Quantity Required<?= $active_bulk_moq > 0 ? ' (Min ' . $active_bulk_moq . ')' : '' ?>
                                        </label>
                                        <input id="inq-qty" type="number" name="quantity"
                                               min="<?= $active_bulk_moq > 0 ? $active_bulk_moq : 1 ?>"
                                               value="<?= e($formData['quantity']) ?>"
                                               class="form-input-premium w-full px-4 py-3 rounded-2xl text-sm font-medium focus:outline-none">
                                        <p id="inq-bulk-moq-msg" class="<?= $active_bulk_moq > 0 ? '' : 'hidden ' ?>text-[11px] text-amber-800 font-subheading font-semibold">
                                            Available for Bulk Orders Only. Minimum Order Quantity (MOQ) Required (Min: 50).
                                        </p>
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-requirements">
                                        Technical Specifications &amp; Requirements
                                    </label>
                                    <textarea id="inq-requirements" name="requirements" rows="3"
                                              class="form-input-premium w-full p-4 rounded-2xl text-sm font-medium focus:outline-none resize-none"
                                              placeholder="Specify technical parameters, target delivery timeframe, custom tolerances, or electrical ratings..."><?= e($formData['requirements']) ?></textarea>
                                </div>

                                <!-- File Attachment & Contact Method -->
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="inq-attachment">
                                            Spec Sheet / Drawing (PDF, DOC, PNG - Max 10MB)
                                        </label>
                                        <input id="inq-attachment" type="file" name="attachment" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                                               class="w-full text-xs text-gray-600 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-btn file:font-bold file:bg-brand-dark file:text-white hover:file:bg-brand-medium border border-gray-200 rounded-2xl p-2 bg-gray-50">
                                    </div>
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading">Preferred Response Channel</label>
                                        <select name="contact_method" class="w-full border border-gray-200 rounded-2xl px-4 py-3 bg-gray-50 text-gray-800 text-xs font-subheading font-medium outline-none focus:ring-2 focus:ring-brand-medium">
                                            <option value="Email" <?= $formData['contact_method'] === 'Email' ? 'selected' : '' ?>>Email Quotation</option>
                                            <option value="Phone" <?= $formData['contact_method'] === 'Phone' ? 'selected' : '' ?>>Phone Call Consultation</option>
                                            <option value="WhatsApp" <?= $formData['contact_method'] === 'WhatsApp' ? 'selected' : '' ?>>WhatsApp Message</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="pt-4">
                                    <button type="submit" id="rfq-submit-btn"
                                            class="btn-primary w-full bg-brand-yellow text-brand-dark font-btn font-bold text-base py-4 rounded-2xl shadow-xl hover:bg-brand-dark hover:text-white transition-all flex items-center justify-center gap-2">
                                        <span>Submit Request for Quote</span>
                                        <i class="fa-solid fa-paper-plane text-xs"></i>
                                    </button>
                                    <p class="text-center text-xs text-gray-400 mt-4 font-subheading flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-lock text-[10px]"></i> Secure SSL 256-bit encrypted RFQ transmission.
                                    </p>
                                </div>

                            </form>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </main>

    <script>
    document.querySelectorAll('.category-pill').forEach(btn => {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.category-pill').forEach(p => {
                p.classList.remove('bg-brand-dark', 'text-white', 'border-brand-dark', 'shadow-sm');
                p.classList.add('bg-gray-50', 'border-gray-200', 'text-gray-700');
            });
            this.classList.add('bg-brand-dark', 'text-white', 'border-brand-dark', 'shadow-sm');
            this.classList.remove('bg-gray-50', 'border-gray-200', 'text-gray-700');
            document.getElementById('inq-category').value = this.dataset.category;
        });
    });

    (function () {
        const prodInput = document.getElementById('inq-prod');
        const qtyInput = document.getElementById('inq-qty');
        const moqMsg = document.getElementById('inq-bulk-moq-msg');
        const form = document.getElementById('rfq-form');

        function getRequiredMoq() {
            const p = (prodInput?.value || '').toLowerCase();
            if (p.includes('scr-25x6mm') || p.includes('fastener screw 1"')) {
                return 50;
            }
            return 1;
        }

        function syncQtyMoq() {
            if (!qtyInput) return 1;
            const moq = getRequiredMoq();
            qtyInput.setAttribute('min', String(moq));
            if (moqMsg) moqMsg.classList.toggle('hidden', moq <= 1);
            return moq;
        }

        prodInput?.addEventListener('input', function () {
            const moq = syncQtyMoq();
            if (moq > 1 && parseInt(qtyInput.value || '0', 10) < moq) {
                qtyInput.value = String(moq);
            }
        });

        form?.addEventListener('submit', function (e) {
            const moq = syncQtyMoq();
            const val = parseInt(qtyInput?.value || '0', 10);
            if (moq > 1 && (isNaN(val) || val < moq)) {
                e.preventDefault();
                if (moqMsg) {
                    moqMsg.classList.remove('hidden', 'text-amber-800');
                    moqMsg.classList.add('text-red-600');
                }
                qtyInput?.focus();
                return;
            }
            const btn = document.getElementById('rfq-submit-btn');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-sm"></i> <span>Submitting RFQ Request...</span>';
            }
        });
    })();
    </script>

<?php require_once __DIR__ . '/components/footer.php'; ?>
