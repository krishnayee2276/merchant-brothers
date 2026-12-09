<?php
/**
 * Admin Layout – <head> block
 * Requires $page_title to be set before include.
 */
$page_title = $page_title ?? 'Admin';
$admin_favicon = '';
try {
    $admin_favicon = get_setting('site_favicon', '');
} catch (\Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> – Merchant Brothers Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <?php if ($admin_favicon !== ''): ?>
    <link rel="icon" href="/merchant-brothers/uploads/<?= e($admin_favicon) ?>">
    <?php endif; ?>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            dark:   '#164A41',
                            medium: '#4D774E',
                            light:  '#9DC88D',
                            yellow: '#F1B24A',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Admin CSS -->
    <link rel="stylesheet" href="/merchant-brothers/admin/assets/css/admin.css">

    <style>
        body, h1, h2, h3, h4, h5, h6, input, select, button, textarea {
            font-family: 'Inter', sans-serif;
        }
        .admin-input {
            width: 100%;
            padding: 0.6rem 0.875rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .admin-input:focus {
            outline: none;
            border-color: #4D774E;
            box-shadow: 0 0 0 3px rgba(77, 119, 78, 0.15);
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans">
<div class="flex min-h-screen">
