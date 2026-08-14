<?php
/**
 * Educational Center Management System
 * Secure Backup Downloader Handler
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('backup_download');

$file = $_GET['file'] ?? '';
$clean_file = basename($file); // Prevent path traversal

$backups_dir = __DIR__ . '/../../backups/';
$full_path = $backups_dir . $clean_file;

if (!empty($clean_file) && file_exists($full_path) && strpos($clean_file, 'backup_') === 0 && pathinfo($clean_file, PATHINFO_EXTENSION) === 'zip') {
    // Audit log
    log_audit("backup_downloaded", "system", 0, "Downloaded backup package: $clean_file");

    // Clean output buffer to prevent corrupted zip packages
    if (ob_get_level()) {
        ob_end_clean();
    }

    header('Content-Description: File Transfer');
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $clean_file . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($full_path));
    readfile($full_path);
    exit;
} else {
    set_flash("Invalid backup download request.", 'danger');
    redirect(APP_URL . '/admin/backup/index.php');
}
