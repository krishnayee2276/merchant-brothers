<?php
/**
 * Admin – Login Page
 */
require_once dirname(__DIR__) . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/functions.php';

admin_session_start();

// Already logged in → go to dashboard
if (!empty($_SESSION[ADMIN_SESSION_KEY])) {
    header('Location: /merchant-brothers/admin/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $now = time();
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'first' => $now];
    if (($now - (int)$attempts['first']) > 900) {
        $attempts = ['count' => 0, 'first' => $now];
    }

    if (!csrf_verify()) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ((int)$attempts['count'] >= 5) {
        $waitMins = max(1, (int)ceil((900 - ($now - (int)$attempts['first'])) / 60));
        $error = "Too many failed login attempts. Please wait {$waitMins} minute(s) before trying again.";
    } else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

        if (empty($email) || empty($password)) {
            $error = 'Please enter both email and password.';
        } else {
            $pdo  = getPDO();
            $stmt = $pdo->prepare('SELECT id, name, password FROM admins WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                unset($_SESSION['login_attempts']);
                admin_login((int) $admin['id'], $remember);
                header('Location: /merchant-brothers/admin/dashboard.php');
                exit;
            } else {
                $attempts['count'] = (int)$attempts['count'] + 1;
                $_SESSION['login_attempts'] = $attempts;
                $error = 'Invalid email or password. Please try again.';
            }
        }
    }
}

$loginLogoDisk = dirname(__DIR__) . '/assets/images/merchant-brothers-exact-current-logo-white-transparent.png';
$loginLogoVer  = file_exists($loginLogoDisk) ? filemtime($loginLogoDisk) : time();
$loginLogoSrc  = '/merchant-brothers/assets/images/merchant-brothers-exact-current-logo-white-transparent.png?v=' . $loginLogoVer;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login – Merchant Brothers</title>
    <meta name="robots" content="noindex, nofollow">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: {
                brand: { dark: '#164A41', medium: '#4D774E', light: '#9DC88D', yellow: '#F1B24A' }
            }}}
        }
    </script>
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap"
          rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        h1,h2,h3 { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-brand-dark flex items-center justify-center p-4">

    <!-- Background pattern -->
    <div class="absolute inset-0 opacity-5"
         style="background-image: repeating-linear-gradient(45deg,#fff 0,#fff 1px,transparent 0,transparent 50%);background-size:20px 20px;"></div>

    <div class="relative w-full max-w-md">

        <!-- Card -->
        <div class="bg-white rounded-3xl shadow-2xl overflow-hidden">

            <!-- Header band -->
            <div class="bg-brand-dark px-8 pt-9 pb-7 text-white text-center">
                <img src="<?= e($loginLogoSrc) ?>"
                     alt="Merchant Brothers Industrial Solutions"
                     width="884"
                     height="327"
                     class="w-full max-w-[235px] h-auto mx-auto object-contain mb-3">
                <h1 class="text-base font-semibold tracking-wider uppercase text-white/85">Admin Control Panel</h1>
            </div>

            <!-- Form -->
            <div class="px-8 py-8">

                <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-400 text-red-700 p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fa-solid fa-circle-xmark"></i>
                    <span class="text-sm"><?= e($error) ?></span>
                </div>
                <?php endif; ?>

                <form method="POST" action="" novalidate>
                    <?= csrf_field() ?>

                    <div class="space-y-5">

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2"
                                   for="email">Email Address</label>
                            <div class="relative">
                                <i class="fa-solid fa-envelope absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <input id="email" type="email" name="email"
                                       value="<?= e($_POST['email'] ?? '') ?>"
                                       required autocomplete="email"
                                       placeholder="Enter admin email address"
                                       class="w-full pl-10 pr-4 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-medium focus:border-transparent transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2"
                                   for="password">Password</label>
                            <div class="relative">
                                <i class="fa-solid fa-lock absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                                <input id="password" type="password" name="password"
                                       required autocomplete="current-password"
                                       placeholder="••••••••"
                                       class="w-full pl-10 pr-12 py-3 border border-gray-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-brand-medium focus:border-transparent transition">
                                <button type="button" id="toggle-password"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                                    <i class="fa-solid fa-eye text-sm" id="eye-icon"></i>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="remember" id="remember"
                                       class="w-4 h-4 accent-brand-medium rounded">
                                <span class="text-sm text-gray-600">Remember me for 30 days</span>
                            </label>
                        </div>

                        <button type="submit"
                                class="w-full bg-brand-dark text-white font-bold py-3.5 rounded-xl hover:bg-brand-medium transition-colors shadow-lg text-sm">
                            Sign In to Admin Panel
                            <i class="fa-solid fa-arrow-right ml-2"></i>
                        </button>

                    </div>
                </form>

                <p class="text-center text-xs text-gray-400 mt-6">
                    <i class="fa-solid fa-shield-halved mr-1 text-brand-medium"></i>
                    Secured access — unauthorized entry is prohibited.
                </p>

            </div>
        </div>

    </div>

    <script>
        // Toggle password visibility
        document.getElementById('toggle-password').addEventListener('click', function () {
            const input   = document.getElementById('password');
            const eyeIcon = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                eyeIcon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                eyeIcon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    </script>

</body>
</html>
