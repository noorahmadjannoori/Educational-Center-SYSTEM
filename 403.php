<?php
/**
 * Educational Center Management System
 * 403 Forbidden / Access Denied Page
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
    <title>403 - <?= __('access_denied') ?></title>
    <!-- Local Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <style>
        body {
            background-color: #f8d7da;
            color: #721c24;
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
            border: 1px solid #f5c6cb;
        }
        .error-container h1 {
            font-size: 5rem;
            font-weight: 800;
            margin: 0;
            color: #dc3545;
        }
    </style>
</head>
<body>
<div class="error-container">
    <h1>403</h1>
    <h3 class="my-3"><?= __('access_denied') ?></h3>
    <p class="text-muted mb-4">You do not have the required role or permission to access this resource.</p>
    <a href="<?= APP_URL ?>/index.php" class="btn btn-danger"><?= __('dashboard') ?></a>
</div>
</body>
</html>
