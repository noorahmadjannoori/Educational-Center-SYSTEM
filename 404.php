<?php
/**
 * Educational Center Management System
 * 404 Not Found Page
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/functions.php';
?>
<!DOCTYPE html>
<html lang="<?= e($current_lang) ?>" dir="<?= $is_rtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found</title>
    <!-- Local Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <style>
        body {
            background-color: #e2e3e5;
            color: #383d41;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
            text-align: center;
        }
        .error-container {
            max-width: 500px;
            padding: 2.5rem;
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            border: 1px solid #d6d8db;
        }
        .error-container h1 {
            font-size: 5rem;
            font-weight: 800;
            margin: 0;
            color: #6c757d;
        }
    </style>
</head>
<body>
<div class="error-container">
    <h1>404</h1>
    <h3 class="my-3"><?= __('not_found') ?></h3>
    <p class="text-muted mb-4">The page or record you are looking for does not exist or has been moved.</p>
    <a href="<?= APP_URL ?>/index.php" class="btn btn-secondary"><?= __('dashboard') ?></a>
</div>
</body>
</html>
