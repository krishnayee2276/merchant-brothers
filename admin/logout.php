<?php
require_once dirname(__DIR__) . '/includes/config.php';
require_once __DIR__ . '/includes/auth.php';
admin_session_start();
admin_logout();
header('Location: /merchant-brothers/admin/login.php');
exit;
