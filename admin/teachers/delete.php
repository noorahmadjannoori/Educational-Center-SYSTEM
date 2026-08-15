<?php
/**
 * Educational Center Management System
 * Safe Teacher Deletion Action
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('teachers_delete');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM teachers WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$tch = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$tch) {
    redirect(APP_URL . '/404.php');
}

// Dependency Check: Block deletion if teacher has classes or salary payments
$chk_cl = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM classes WHERE teacher_id = ?");
mysqli_stmt_bind_param($chk_cl, "i", $id);
mysqli_stmt_execute($chk_cl);
$class_count = mysqli_fetch_assoc(mysqli_stmt_get_result($chk_cl))['total'];
mysqli_stmt_close($chk_cl);

if ($class_count > 0) {
    set_flash("Teacher '{$tch['full_name']}' cannot be deleted because {$class_count} class assignment(s) exist. Please set teacher status to 'Inactive' instead.", "danger");
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        mysqli_begin_transaction($conn);
        try {
            // Delete photo if exists
            if (!empty($tch['photo']) && file_exists(__DIR__ . '/../../' . $tch['photo'])) {
                @unlink(__DIR__ . '/../../' . $tch['photo']);
            }

            // Delete linked user account
            $stmt_u = mysqli_prepare($conn, "DELETE FROM users WHERE teacher_id = ?");
            mysqli_stmt_bind_param($stmt_u, "i", $id);
            mysqli_stmt_execute($stmt_u);
            mysqli_stmt_close($stmt_u);

            // Delete teacher row
            $del_stmt = mysqli_prepare($conn, "DELETE FROM teachers WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($del_stmt, "i", $id);
            mysqli_stmt_execute($del_stmt);
            mysqli_stmt_close($del_stmt);

            mysqli_commit($conn);

            log_audit('teacher_deleted', 'teachers', $id, "Deleted teacher record {$tch['teacher_id']} - {$tch['full_name']}");
            set_flash("Teacher '{$tch['full_name']}' deleted successfully.", "success");
            redirect('index.php');
        } catch (Exception $e) {
            mysqli_rollback($conn);
            set_flash("Failed to delete teacher: " . $e->getMessage(), "danger");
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
                <i class="bi bi-exclamation-triangle me-2"></i>Confirm Teacher Deletion
            </div>
            <div class="card-body p-4 text-center">
                <p class="fs-5 fw-semibold mb-2">Are you sure you want to delete this teacher faculty member?</p>
                <div class="alert alert-light border my-3">
                    <strong class="text-danger fs-5 d-block"><?= e($tch['teacher_id'] . ' - ' . $tch['full_name']) ?></strong>
                    <span class="text-muted small">Specialization: <?= e($tch['specialization']) ?> | Joined: <?= format_date($tch['joining_date']) ?></span>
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
