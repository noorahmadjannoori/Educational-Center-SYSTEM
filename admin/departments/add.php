<?php
/**
 * Educational Center Management System
 * Add New Department
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('departments_add');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF verification failed.";
    }

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if (empty($name)) {
        $errors[] = "Department Name is required.";
    }

    if (!in_array($status, ['active', 'inactive'])) {
        $errors[] = "Invalid status selected.";
    }

    // Uniqueness check
    if (empty($errors)) {
        $stmt_check = mysqli_prepare($conn, "SELECT id FROM departments WHERE name = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_check, "s", $name);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);
        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $errors[] = "A department with this name already exists.";
        }
        mysqli_stmt_close($stmt_check);
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO departments (name, description, status) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sss", $name, $description, $status);
        if (mysqli_stmt_execute($stmt)) {
            $id = mysqli_insert_id($conn);
            log_audit("department_added", "departments", $id, "Added department: " . $name);
            set_flash("Department successfully created.", "success");
            redirect("index.php");
        } else {
            $errors[] = "Failed to save the record to the database.";
        }
        mysqli_stmt_close($stmt);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    <h2 class="h3 mb-0"><?= __('add_new') ?> Department</h2>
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

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST">
            <?php csrf_field(); ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label"><?= __('name') ?> <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. English, Computer Science" value="<?= e($_POST['name'] ?? '') ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label"><?= __('status') ?> <span class="text-danger">*</span></label>
                    <select name="status" class="form-select">
                        <option value="active"><?= __('active') ?></option>
                        <option value="inactive"><?= __('inactive') ?></option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label"><?= __('description') ?></label>
                    <textarea name="description" class="form-control" rows="4" placeholder="Brief description of the department..."><?= e($_POST['description'] ?? '') ?></textarea>
                </div>
                <div class="col-12 text-end border-top pt-3">
                    <a href="index.php" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-primary"><?= __('save') ?></button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
