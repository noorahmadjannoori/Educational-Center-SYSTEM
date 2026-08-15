<?php
/**
 * Educational Center Management System
 * Safe Employee Deletion Action
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('employees_delete');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM employees WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$emp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$emp) {
    redirect(APP_URL . '/404.php');
}

// Dependency Check: Block deletion if employee has salary payments
$chk_s = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM employee_salaries WHERE employee_id = ?");
mysqli_stmt_bind_param($chk_s, "i", $id);
mysqli_stmt_execute($chk_s);
$salary_count = mysqli_fetch_assoc(mysqli_stmt_get_result($chk_s))['total'];
mysqli_stmt_close($chk_s);

if ($salary_count > 0) {
    set_flash("Employee '{$emp['full_name']}' cannot be deleted because {$salary_count} salary history stub(s) exist. Please set status to 'Inactive' instead.", "danger");
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        mysqli_begin_transaction($conn);
        try {
            if (!empty($emp['photo']) && file_exists(__DIR__ . '/../../' . $emp['photo'])) {
                @unlink(__DIR__ . '/../../' . $emp['photo']);
            }

            $del_stmt = mysqli_prepare($conn, "DELETE FROM employees WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($del_stmt, "i", $id);
            mysqli_stmt_execute($del_stmt);
            mysqli_stmt_close($del_stmt);

            mysqli_commit($conn);

            log_audit('employee_deleted', 'employees', $id, "Deleted employee record {$emp['employee_id']} - {$emp['full_name']}");
            set_flash("Employee '{$emp['full_name']}' deleted successfully.", "success");
            redirect('index.php');
        } catch (Exception $e) {
            mysqli_rollback($conn);
            set_flash("Failed to delete employee: " . $e->getMessage(), "danger");
            redirect('index.php');
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card shadow-sm border-danger">
            <div class="card-header bg-danger text-white py-3 fw-bold">
                <i class="bi bi-exclamation-triangle me-2"></i>Confirm Employee Deletion
            </div>
            <div class="card-body p-4 text-center">
                <p class="fs-5 fw-semibold mb-2">Are you sure you want to delete this staff employee record?</p>
                <div class="alert alert-light border my-3">
                    <strong class="text-danger fs-5 d-block"><?= e($emp['employee_id'] . ' - ' . $emp['full_name']) ?></strong>
                    <span class="text-muted small">Position: <?= e($emp['position']) ?> | Joined: <?= format_date($emp['joining_date']) ?></span>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">

                    <div class="d-flex justify-content-center gap-2 mt-4">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i>Permanently Delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
