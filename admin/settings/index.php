<?php
/**
 * Educational Center Management System
 * System Settings Configuration UI
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('settings_edit');

// Fetch current settings into array
$settings = [];
$res = mysqli_query($conn, "SELECT setting_key, setting_value FROM settings");
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = __('csrf_token_invalid');
    } else {
        $updatable_keys = [
            'center_name', 'center_address', 'center_phone', 'center_email',
            'currency', 'default_language', 'timezone', 'date_format',
            'student_id_prefix', 'teacher_id_prefix', 'employee_id_prefix', 'receipt_prefix',
            'records_per_page'
        ];

        mysqli_begin_transaction($conn);
        try {
            foreach ($updatable_keys as $key) {
                if (isset($_POST[$key])) {
                    $val = trim($_POST[$key]);
                    $stmt = mysqli_prepare($conn, "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                    mysqli_stmt_bind_param($stmt, "ss", $key, $val);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $settings[$key] = $val;
                }
            }

            mysqli_commit($conn);
            log_audit('settings_updated', 'settings', 0, "Updated system configuration settings");
            set_flash('success', "System settings updated successfully!");
            redirect('index.php');
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Failed to update settings: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <h2 class="h3 mb-0">Central System Settings</h2>
    <span class="text-muted small">Configure educational center identity, localized preferences, and ID prefix defaults</span>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="">
    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

    <div class="row g-4">
        <!-- Center Identity -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white py-3 fw-bold"><i class="bi bi-building me-2 text-primary"></i>Center Identity Information</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="center_name" class="form-label fw-semibold">Educational Center Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="center_name" name="center_name" value="<?= e($settings['center_name'] ?? APP_NAME) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label for="center_phone" class="form-label fw-semibold">Center Phone / Contact</label>
                        <input type="text" class="form-control" id="center_phone" name="center_phone" value="<?= e($settings['center_phone'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="center_email" class="form-label fw-semibold">Center Email Address</label>
                        <input type="email" class="form-control" id="center_email" name="center_email" value="<?= e($settings['center_email'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <label for="center_address" class="form-label fw-semibold">Physical Address</label>
                        <textarea class="form-control" id="center_address" name="center_address" rows="3"><?= e($settings['center_address'] ?? '') ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Localized & Formatting Defaults -->
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-white py-3 fw-bold"><i class="bi bi-sliders me-2 text-success"></i>System Formatting & Prefixes</div>
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="currency" class="form-label fw-semibold">Monetary Currency</label>
                            <input type="text" class="form-control fw-bold" id="currency" name="currency" value="<?= e($settings['currency'] ?? 'AFN') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="default_language" class="form-label fw-semibold">Default Interface Language</label>
                            <select class="form-select" id="default_language" name="default_language">
                                <option value="en" <?= ($settings['default_language'] ?? 'en') === 'en' ? 'selected' : '' ?>>English (LTR)</option>
                                <option value="ps" <?= ($settings['default_language'] ?? 'en') === 'ps' ? 'selected' : '' ?>>Pashto / پښتو (RTL)</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="student_id_prefix" class="form-label fw-semibold">Student ID Prefix</label>
                            <input type="text" class="form-control" id="student_id_prefix" name="student_id_prefix" value="<?= e($settings['student_id_prefix'] ?? 'STD-') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="teacher_id_prefix" class="form-label fw-semibold">Teacher ID Prefix</label>
                            <input type="text" class="form-control" id="teacher_id_prefix" name="teacher_id_prefix" value="<?= e($settings['teacher_id_prefix'] ?? 'TCH-') ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="employee_id_prefix" class="form-label fw-semibold">Employee ID Prefix</label>
                            <input type="text" class="form-control" id="employee_id_prefix" name="employee_id_prefix" value="<?= e($settings['employee_id_prefix'] ?? 'EMP-') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="receipt_prefix" class="form-label fw-semibold">Receipt Number Prefix</label>
                            <input type="text" class="form-control" id="receipt_prefix" name="receipt_prefix" value="<?= e($settings['receipt_prefix'] ?? 'REC-') ?>" required>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="timezone" class="form-label fw-semibold">Timezone</label>
                            <input type="text" class="form-control" id="timezone" name="timezone" value="<?= e($settings['timezone'] ?? 'Asia/Kabul') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="records_per_page" class="form-label fw-semibold">Records Per Page</label>
                            <input type="number" class="form-control" id="records_per_page" name="records_per_page" value="<?= e($settings['records_per_page'] ?? '20') ?>" required>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end mt-4">
        <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i>Save System Settings</button>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
