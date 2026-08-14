<?php
/**
 * Educational Center Management System
 * Global Header Component (Offline-first, responsive navigation)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/permissions.php';

$current_role = current_user_role();
$username = current_username();
?>
<!DOCTYPE html>
<html lang="<?= e($current_lang) ?>" dir="<?= $is_rtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?></title>
    <!-- Local Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <!-- Local Bootstrap Icons -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <!-- Custom Theme Styling -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
    <!-- Print Specific Stylesheet -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/print.css" media="print">
</head>
<body class="bg-light">

<!-- Top Header Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark px-4 py-3 print-hide">
    <div class="container-fluid p-0">
        <a class="navbar-brand d-flex align-items-center fw-bold fs-4" href="<?= APP_URL ?>/index.php">
            <i class="bi bi-mortarboard-fill text-primary me-2"></i>
            <span><?= e(APP_NAME) ?></span>
        </a>
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#topNavbar" aria-controls="topNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="topNavbar">
            <div class="ms-auto d-flex align-items-center gap-3 mt-3 mt-lg-0">
                <!-- Multilingual Switcher -->
                <div class="btn-group">
                    <a href="?lang=en" class="btn btn-sm btn-outline-light <?= $current_lang === 'en' ? 'active' : '' ?>">English</a>
                    <a href="?lang=ps" class="btn btn-sm btn-outline-light <?= $current_lang === 'ps' ? 'active' : '' ?>">پښتو</a>
                </div>

                <!-- User Session Context Details -->
                <div class="text-light small text-lg-end">
                    <span class="d-block fw-bold text-white"><?= e($username) ?></span>
                    <span class="text-muted text-capitalize" style="font-size: 0.75rem;"><?= e($current_role) ?></span>
                </div>

                <a href="<?= APP_URL ?>/logout.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right me-1"></i><?= __('logout') ?></a>
            </div>
        </div>
    </div>
</nav>

<div class="d-flex" id="wrapper">
    <!-- Sidebar Include (Loaded only on authenticated screens) -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <!-- Main Content Container -->
    <div id="page-content-wrapper" class="w-100 p-4 p-md-5">
        <!-- Flash Messaging Alert Notifications -->
        <?php if ($flash = get_flash()): ?>
            <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show print-hide" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i>
                <?= e($flash['message']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
