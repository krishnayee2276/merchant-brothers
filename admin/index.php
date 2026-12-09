<?php
// Admin root → redirect to dashboard (or login)
require_once dirname(__DIR__) . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/csrf.php';
admin_session_start();
require_auth();
header('Location: /merchant-brothers/admin/dashboard.php');
exit;
