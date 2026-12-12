<?php
$current_page = 'contact';
$page_title   = 'Contact Us – Get in Touch & Sales Support';
$page_desc    = 'Contact Merchant Brothers for technical inquiries, sales support, and quote requests for industrial machinery components in Mehsana, Gujarat.';
$schema_breadcrumbs = [
    ['name' => 'Home', 'url' => '/index.php'],
    ['name' => 'Contact Us', 'url' => '/contact.php']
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

$formData = [
    'full_name' => '',
    'company'   => '',
    'email'     => '',
    'phone'     => '',
    'subject'   => '',
    'message'   => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $now = time();
    if (!csrf_verify()) {
        $error_msg = 'Security token invalid or expired. Please try submitting again.';
    } elseif (!empty($_SESSION['contact_last_submit']) && ($now - (int)$_SESSION['contact_last_submit']) < 5) {
        $error_msg = 'Please wait a few seconds before submitting another message.';
    } else {
        $cleanSingle = fn(string $v, int $max = 150) => trim(mb_substr(preg_replace('/[\r\n\x00-\x1F\x7F]+/u', ' ', $v), 0, $max, 'UTF-8'));
        $formData['full_name'] = $cleanSingle((string)($_POST['full_name'] ?? ''), 100);
        $formData['company']   = $cleanSingle((string)($_POST['company'] ?? ''), 150);
        $formData['email']     = $cleanSingle((string)($_POST['email'] ?? ''), 150);
        $formData['phone']     = $cleanSingle((string)($_POST['phone'] ?? ''), 30);
        $formData['subject']   = $cleanSingle((string)($_POST['subject'] ?? ''), 180);
        $formData['message']   = trim(mb_substr(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', (string)($_POST['message'] ?? '')), 0, 3000, 'UTF-8'));

        if (empty($formData['full_name']) || empty($formData['email']) || empty($formData['message'])) {
            $error_msg = 'Please fill in all required fields: Name, Email, and Message.';
        } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
            $error_msg = 'Please enter a valid email address.';
        } else {
            try {
                $pdo = getPDO();
                $stmt = $pdo->prepare(
                    'INSERT INTO contact_messages (full_name, company, email, phone, subject, message, is_read, reply_status, created_at)
                     VALUES (?, ?, ?, ?, ?, ?, 0, "pending", NOW())'
                );
                $stmt->execute([
                    $formData['full_name'],
                    $formData['company'],
                    $formData['email'],
                    $formData['phone'],
                    $formData['subject'],
                    $formData['message']
                ]);
                $newContactId = (int) $pdo->lastInsertId();

                try {
                    require_once __DIR__ . '/admin/includes/notifications.php';
                    $senderInfo = $formData['full_name'] . ($formData['company'] !== '' ? ' (' . $formData['company'] . ')' : '');
                    create_admin_notification(
                        $pdo,
                        'contact',
                        $newContactId,
                        'New Contact Message: ' . ($formData['subject'] !== '' ? $formData['subject'] : 'General Inquiry'),
                        'From ' . $senderInfo
                    );
                } catch (\Throwable $ne) {}

                // Send Emails
                $adminEmail = get_setting('site_email', 'info.merchantbrothers@gmail.com');
                
                // Admin Notification
                $adminSubject = "New Contact Message: " . ($formData['subject'] ?: 'Inquiry from Website');
                $adminBody = "You have received a new contact message from the website:\n\n" .
                             "Name: {$formData['full_name']}\n" .
                             "Company: {$formData['company']}\n" .
                             "Email: {$formData['email']}\n" .
                             "Phone: {$formData['phone']}\n" .
                             "Subject: {$formData['subject']}\n\n" .
                             "Message:\n{$formData['message']}";
                $adminRecipients = array_values(array_unique(array_filter([
                    'info.merchantbrothers@gmail.com',
                    $adminEmail,
                ])));
                foreach ($adminRecipients as $rcpt) {
                    send_email($rcpt, $adminSubject, $adminBody, $formData['full_name'] . ' (via Website)', $formData['email']);
                }

                // Customer Confirmation
                $custSubject = "Thank you for contacting Merchant Brothers";
                $custBody = "Dear {$formData['full_name']},\n\n" .
                            "Thank you for contacting Merchant Brothers. We have received your message regarding '{$formData['subject']}' and our engineering team will get back to you within 24 business hours.\n\n" .
                            "Best regards,\nMerchant Brothers Technical Support Team";
                send_email($formData['email'], $custSubject, $custBody, 'Merchant Brothers', 'info.merchantbrothers@gmail.com');

                $_SESSION['contact_last_submit'] = time();
                csrf_regenerate();
                $success_msg = 'Thank you for reaching out! Your message has been sent successfully. We will get back to you shortly.';
                $formData = ['full_name' => '', 'company' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
            } catch (\Throwable $e) {
                $error_msg = 'An error occurred while saving your message. Please try again.';
            }
        }
    }
}

require_once __DIR__ . '/components/header.php';
require_once __DIR__ . '/components/navbar.php';
?>

    <!-- ═══════════════════════════════════════════════
         PAGE HEADER
         ═══════════════════════════════════════════════ -->
    <div class="pt-32 pb-16 bg-brand-dark text-white text-center relative overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-b from-black/20 to-brand-dark"></div>
        <div class="container mx-auto px-6 relative z-10 reveal-fade-up">
            <span class="inline-block px-3 py-1 rounded-full bg-white/10 text-brand-yellow text-xs font-subheading uppercase tracking-widest mb-3 border border-white/10">
                Direct Engineering Support
            </span>
            <h1 class="text-4xl md:text-5xl font-heading font-extrabold mb-4">Contact Our Technical Team</h1>
            <p class="text-brand-light/80 max-w-xl mx-auto font-subheading text-base">
                Have questions regarding specs, part availability, or bulk B2B procurement? Reach out directly.
            </p>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════
         CONTACT INFO + FORM
         ═══════════════════════════════════════════════ -->
    <section class="py-20 bg-gray-50 font-sans">
        <div class="container mx-auto px-6">
            <div class="flex flex-col lg:flex-row gap-12">

                <!-- Info Side -->
                <div class="lg:w-1/3 space-y-8 reveal-fade-up">

                    <div class="bg-white p-8 rounded-3xl border border-gray-200/70 shadow-sm hover:shadow-md transition-shadow">
                        <div class="w-12 h-12 bg-brand-yellow/10 rounded-2xl flex items-center justify-center text-brand-dark mb-5">
                            <i class="fa-solid fa-building text-xl"></i>
                        </div>
                        <h3 class="text-xl font-heading font-bold text-brand-dark mb-3">Corporate Headquarters</h3>
                        <p class="text-gray-600 text-sm font-subheading leading-relaxed">
                            <?= nl2br(e(get_setting('site_address', 'FF -23, merchant brothers, Kanku Complex, Opp. Welcome Party Plot, Modhera Road, Mehsana - 384002'))) ?>
                        </p>
                    </div>

                    <div class="bg-white p-8 rounded-3xl border border-gray-200/70 shadow-sm hover:shadow-md transition-shadow">
                        <div class="w-12 h-12 bg-brand-medium/10 rounded-2xl flex items-center justify-center text-brand-medium mb-5">
                            <i class="fa-solid fa-headset text-xl"></i>
                        </div>
                        <h3 class="text-xl font-heading font-bold text-brand-dark mb-4">Direct Communication</h3>
                        <div class="space-y-4 font-subheading text-sm">
                            <a href="tel:<?= e(get_setting('site_phone', '8128464275')) ?>"
                               class="flex items-center gap-3 text-gray-700 hover:text-brand-medium transition-colors group">
                                <i class="fa-solid fa-phone text-brand-yellow group-hover:scale-110 transition-transform"></i>
                                <span class="font-medium"><?= e(get_setting('site_phone', '8128464275')) ?></span>
                            </a>
                            <a href="mailto:<?= e(get_setting('site_email', 'info.merchantbrothers@gmail.com')) ?>"
                               class="flex items-center gap-3 text-gray-700 hover:text-brand-medium transition-colors group">
                                <i class="fa-solid fa-envelope text-brand-yellow group-hover:scale-110 transition-transform"></i>
                                <span class="font-medium"><?= e(get_setting('site_email', 'info.merchantbrothers@gmail.com')) ?></span>
                            </a>
                            <a href="https://wa.me/918128464275" target="_blank"
                               class="flex items-center gap-3 text-[#25D366] hover:text-green-600 transition-colors group font-bold">
                                <i class="fa-brands fa-whatsapp text-lg group-hover:scale-110 transition-transform"></i>
                                <span>Instant WhatsApp Chat</span>
                            </a>
                        </div>
                    </div>

                    <div class="bg-brand-dark text-white p-8 rounded-3xl">
                        <h3 class="text-lg font-heading font-bold mb-4 text-brand-yellow">Operations Schedule</h3>
                        <ul class="space-y-3 font-subheading text-xs text-brand-light/80">
                            <li class="flex justify-between border-b border-white/10 pb-2"><span>Monday - Friday:</span> <span class="font-bold text-white">8:00 AM - 6:00 PM</span></li>
                            <li class="flex justify-between border-b border-white/10 pb-2"><span>Saturday:</span> <span class="font-bold text-white">9:00 AM - 2:00 PM</span></li>
                            <li class="flex justify-between pt-1"><span>Sunday:</span> <span class="text-brand-yellow font-bold">Closed (Emergency Only)</span></li>
                        </ul>
                    </div>

                </div>

                <!-- Form Side -->
                <div class="lg:w-2/3 reveal-fade-up stagger-2">
                    <div class="bg-white p-8 md:p-12 rounded-3xl border border-gray-200/70 shadow-sm">
                        <h3 class="text-2xl sm:text-3xl font-heading font-bold text-brand-dark mb-2">Send Us a Direct Message</h3>
                        <p class="text-gray-500 mb-8 font-subheading text-sm">Complete the contact form below and our technical engineers will review your request within 24 hours.</p>

                        <?php if (!empty($success_msg)): ?>
                        <div class="mb-8 p-6 bg-green-50 border-l-4 border-green-500 rounded-2xl text-green-800 text-sm font-subheading font-medium flex items-center gap-4">
                            <i class="fa-solid fa-circle-check text-2xl text-green-600 shrink-0"></i>
                            <span><?= e($success_msg) ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($error_msg)): ?>
                        <div class="mb-8 p-6 bg-red-50 border-l-4 border-red-500 rounded-2xl text-red-800 text-sm font-subheading font-medium flex items-center gap-4">
                            <i class="fa-solid fa-circle-xmark text-2xl text-red-600 shrink-0"></i>
                            <span><?= e($error_msg) ?></span>
                        </div>
                        <?php endif; ?>

                        <form action="" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-6" id="contact-form">
                            <?= csrf_field() ?>

                            <div class="space-y-2">
                                <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="contact-name">
                                    Full Name <span class="text-red-500">*</span>
                                </label>
                                <input id="contact-name" type="text" name="full_name" required value="<?= e($formData['full_name']) ?>" placeholder="John Doe"
                                       class="form-input-premium w-full px-5 py-3.5 rounded-2xl text-sm font-medium focus:outline-none">
                            </div>

                            <div class="space-y-2">
                                <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="contact-company">
                                    Company Name
                                </label>
                                <input id="contact-company" type="text" name="company" value="<?= e($formData['company']) ?>" placeholder="E.g. Siemens / Industrial Corp"
                                       class="form-input-premium w-full px-5 py-3.5 rounded-2xl text-sm font-medium focus:outline-none">
                            </div>

                            <div class="space-y-2">
                                <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="contact-email">
                                    Email Address <span class="text-red-500">*</span>
                                </label>
                                <input id="contact-email" type="email" name="email" required value="<?= e($formData['email']) ?>" placeholder="john@company.com"
                                       class="form-input-premium w-full px-5 py-3.5 rounded-2xl text-sm font-medium focus:outline-none">
                            </div>

                            <div class="space-y-2">
                                <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="contact-phone">
                                    Phone Number
                                </label>
                                <input id="contact-phone" type="tel" name="phone" value="<?= e($formData['phone']) ?>" placeholder="+91 81284 64275"
                                       class="form-input-premium w-full px-5 py-3.5 rounded-2xl text-sm font-medium focus:outline-none">
                            </div>

                            <div class="space-y-2 md:col-span-2">
                                <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="contact-subject">
                                    Subject
                                </label>
                                <input id="contact-subject" type="text" name="subject" value="<?= e($formData['subject']) ?>" placeholder="Part Inquiry / Technical Specs"
                                       class="form-input-premium w-full px-5 py-3.5 rounded-2xl text-sm font-medium focus:outline-none">
                            </div>

                            <div class="space-y-2 md:col-span-2">
                                <label class="text-xs font-bold text-brand-dark uppercase tracking-wider font-subheading" for="contact-message">
                                    Message Details <span class="text-red-500">*</span>
                                </label>
                                <textarea id="contact-message" name="message" rows="5" required placeholder="Describe your inquiry or requirement..."
                                          class="form-input-premium w-full px-5 py-3.5 rounded-2xl text-sm font-medium focus:outline-none resize-none"><?= e($formData['message']) ?></textarea>
                            </div>

                            <div class="md:col-span-2 pt-2">
                                <button type="submit" id="submit-btn"
                                        class="btn-primary w-full bg-brand-dark text-white font-btn font-bold py-4 rounded-2xl hover:bg-brand-medium transition-all shadow-lg flex items-center justify-center gap-2">
                                    <span>Submit Message</span>
                                    <i class="fa-solid fa-paper-plane text-xs"></i>
                                </button>
                            </div>
                        </form>

                    </div>
                </div>

            </div>
        </div>
    </section>

    <script>
    document.getElementById('contact-form')?.addEventListener('submit', function() {
        const btn = document.getElementById('submit-btn');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin text-sm"></i> <span>Sending Message...</span>';
        }
    });
    </script>

<?php require_once __DIR__ . '/components/footer.php'; ?>
