<?php
/**
 * Educational Center Management System
 * Admin Database and Files Backup & Restore System
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('backup_view');

$backups_dir = __DIR__ . '/../../backups/';

// Ensure backups directory exists and is secured
if (!is_dir($backups_dir)) {
    mkdir($backups_dir, 0755, true);
}
// Add .htaccess to protect backups folder from direct public web downloads
if (!file_exists($backups_dir . '.htaccess')) {
    file_put_contents($backups_dir . '.htaccess', "Deny from all\n");
}

$errors = [];
$success_msg = '';

// Helper to ZIP database.sql + uploads + images
function create_system_backup($conn, $backups_dir) {
    $timestamp = date('Y-m-d_H-i-s');
    $backup_name = 'backup_' . $timestamp;
    $zip_filename = $backups_dir . $backup_name . '.zip';

    // 1. Generate SQL Dump of Database
    $sql_dump = "-- Educational Center Backup Dump\n";
    $sql_dump .= "-- Date: " . date('Y-m-d H:i:s') . "\n\n";
    $sql_dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    $tables_res = mysqli_query($conn, "SHOW TABLES");
    while ($table_row = mysqli_fetch_row($tables_res)) {
        $table = $table_row[0];

        // Structure
        $create_res = mysqli_query($conn, "SHOW CREATE TABLE `$table`");
        $create_row = mysqli_fetch_assoc($create_res);
        $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n";
        $sql_dump .= $create_row['Create Table'] . ";\n\n";

        // Data
        $data_res = mysqli_query($conn, "SELECT * FROM `$table`");
        while ($row = mysqli_fetch_assoc($data_res)) {
            $fields = array_keys($row);
            $escaped_vals = [];
            foreach ($row as $val) {
                if ($val === null) {
                    $escaped_vals[] = "NULL";
                } else {
                    $escaped_vals[] = "'" . mysqli_real_escape_string($conn, $val) . "'";
                }
            }
            $sql_dump .= "INSERT INTO `$table` (`" . implode("`, `", $fields) . "`) VALUES (" . implode(", ", $escaped_vals) . ");\n";
        }
        $sql_dump .= "\n";
    }
    $sql_dump .= "SET FOREIGN_KEY_CHECKS=1;\n";

    // 2. Archive everything using ZipArchive
    $zip = new ZipArchive();
    if ($zip->open($zip_filename, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new Exception("Could not create ZIP package.");
    }

    // Add sql dump
    $zip->addFromString('database.sql', $sql_dump);

    // Helper to recursively add folders
    $add_folder = function($path, $archive_subfolder) use ($zip, &$add_folder) {
        if (!is_dir($path)) return;
        $files = scandir($path);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') continue;
            $full_path = $path . '/' . $file;
            $archive_path = $archive_subfolder . '/' . $file;
            if (is_dir($full_path)) {
                $zip->addEmptyDir($archive_path);
                $add_folder($full_path, $archive_path);
            } else {
                $zip->addFile($full_path, $archive_path);
            }
        }
    };

    // Add uploaded files and images
    $zip->addEmptyDir('uploads');
    $add_folder(__DIR__ . '/../../uploads', 'uploads');

    $zip->close();
    return $backup_name . '.zip';
}

// Handle "Create Backup" Form Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_create'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    require_permission('backup_create');

    try {
        $file_created = create_system_backup($conn, $backups_dir);
        log_audit("backup_created", "system", 0, "Created complete backup package: $file_created");
        $success_msg = "Complete system backup created successfully: $file_created";
    } catch (Exception $e) {
        $errors[] = "Backup creation failed: " . $e->getMessage();
    }
}

// Handle "Delete Backup" Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_delete'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    require_permission('backup_delete');

    $filename = $_POST['filename'] ?? '';
    $clean_filename = basename($filename); // Prevent path traversal ../
    $full_path = $backups_dir . $clean_filename;

    if (!empty($clean_filename) && file_exists($full_path) && strpos($clean_filename, 'backup_') === 0) {
        unlink($full_path);
        log_audit("backup_deleted", "system", 0, "Deleted backup package: $clean_filename");
        $success_msg = "Backup package $clean_filename deleted successfully.";
    } else {
        $errors[] = "Invalid backup file selection.";
    }
}

// Handle "Restore Backup" Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_restore'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    require_permission('backup_restore');

    $filename = $_POST['filename'] ?? '';
    $clean_filename = basename($filename); // Path traversal check
    $full_path = $backups_dir . $clean_filename;

    if (!empty($clean_filename) && file_exists($full_path) && strpos($clean_filename, 'backup_') === 0) {
        // Start Restore
        mysqli_begin_transaction($conn);
        try {
            // 1. Create an Automatic Safety Backup before restoring
            $safety_file = create_system_backup($conn, $backups_dir);
            log_audit("safety_backup_created", "system", 0, "Auto safety backup created: $safety_file");

            // 2. Open Zip Archive
            $zip = new ZipArchive();
            if ($zip->open($full_path) !== true) {
                throw new Exception("Cannot read ZIP package.");
            }

            // Verify package integrity (must contain database.sql)
            if ($zip->locateName('database.sql') === false) {
                $zip->close();
                throw new Exception("Invalid backup package: Missing database.sql schema.");
            }

            // Extract SQL Dump from ZIP
            $sql_content = $zip->getFromName('database.sql');

            // 3. Execute SQL Statements
            // Split queries carefully by semicolon
            $queries = explode(";\n", $sql_content);
            foreach ($queries as $q) {
                $q = trim($q);
                if ($q !== '' && strpos($q, '--') !== 0) {
                    if (!mysqli_query($conn, $q)) {
                        throw new Exception("Database restoration script failed at query: " . substr($q, 0, 50) . "... Error: " . mysqli_error($conn));
                    }
                }
            }

            // 4. Extract folders/files
            // Temporarily clear current public folders safely
            $clear_folder = function($dir) use (&$clear_folder) {
                if (!is_dir($dir)) return;
                $files = scandir($dir);
                foreach ($files as $file) {
                    if ($file === '.' || $file === '..') continue;
                    $full = $dir . '/' . $file;
                    if (is_dir($full)) {
                        $clear_folder($full);
                        rmdir($full);
                    } else {
                        unlink($full);
                    }
                }
            };
            $clear_folder(__DIR__ . '/../../uploads');

            // Extract files back to root path
            $zip->extractTo(__DIR__ . '/../../');
            $zip->close();

            mysqli_commit($conn);
            log_audit("backup_restored", "system", 0, "Restored complete system from backup package: $clean_filename");
            $success_msg = "System restored successfully from backup package: $clean_filename. An automatic safety backup was saved under $safety_file.";

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Restoration failed: " . $e->getMessage();
        }
    } else {
        $errors[] = "Invalid backup package selection.";
    }
}

// Fetch all backup packages
$backups_list = [];
if (is_dir($backups_dir)) {
    $files = scandir($backups_dir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..' || $file === '.htaccess' || pathinfo($file, PATHINFO_EXTENSION) !== 'zip') {
            continue;
        }
        $full_path = $backups_dir . $file;
        $backups_list[] = [
            'filename' => $file,
            'size' => filesize($full_path),
            'date' => filemtime($full_path)
        ];
    }
}
// Sort newest first
usort($backups_list, function($a, $b) {
    return $b['date'] - $a['date'];
});

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center">
    <h2 class="h3 mb-0">System Backup & Restore</h2>
    <?php if (has_permission('backup_create')): ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
            <button type="submit" name="action_create" class="btn btn-primary"><i class="bi bi-cloud-upload me-1"></i>Create System Backup</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($success_msg !== ''): ?>
    <div class="alert alert-success"><?= e($success_msg) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-list-stars me-1 text-primary"></i>Available Backup Archives</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Archive Package Name</th>
                        <th>Created Date & Time</th>
                        <th>File Size</th>
                        <th>Archive Content</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($backups_list)): ?>
                        <?php foreach ($backups_list as $b): ?>
                            <tr>
                                <td class="fw-bold text-dark"><i class="bi bi-file-earmark-zip text-warning me-2"></i><?= e($b['filename']) ?></td>
                                <td><?= date('Y-m-d H:i:s', $b['date']) ?></td>
                                <td class="small fw-semibold text-secondary"><?= number_format($b['size'] / 1024 / 1024, 2) ?> MB</td>
                                <td><span class="badge bg-light text-dark border">Database + Uploads</span></td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <!-- Restore Action -->
                                        <?php if (has_permission('backup_restore')): ?>
                                            <form method="POST" class="d-inline confirm-form-restore">
                                                <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                                                <input type="hidden" name="action_restore" value="1">
                                                <input type="hidden" name="filename" value="<?= e($b['filename']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-success py-1 px-2" onclick="return confirm('WARNING: Restoring this backup will replace all current database tables and uploads files. An automatic safety backup will be created first. Proceed?')">
                                                    <i class="bi bi-arrow-repeat me-1"></i>Restore
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <!-- Download action -->
                                        <?php if (has_permission('backup_download')): ?>
                                            <a href="download.php?file=<?= urlencode($b['filename']) ?>" class="btn btn-sm btn-outline-primary py-1 px-2"><i class="bi bi-download me-1"></i>Download</a>
                                        <?php endif; ?>

                                        <!-- Delete action -->
                                        <?php if (has_permission('backup_delete')): ?>
                                            <form method="POST" class="d-inline confirm-form">
                                                <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                                                <input type="hidden" name="action_delete" value="1">
                                                <input type="hidden" name="filename" value="<?= e($b['filename']) ?>">
                                                <button type="submit" class="btn btn-action btn-outline-danger" title="Delete Archive">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">No system backup archives generated yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
