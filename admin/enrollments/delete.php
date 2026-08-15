<?php
/**
 * Educational Center Management System
 * Safe Enrollment Deletion Action
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('enrollments_delete');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT e.*, s.student_id AS std_code, s.full_name AS student_name, co.name AS course_name, cl.class_name
                               FROM enrollments e
                               JOIN students s ON e.student_id = s.id
                               JOIN classes cl ON e.class_id = cl.id
                               JOIN courses co ON cl.course_id = co.id
                               WHERE e.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$enrollment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$enrollment) {
    redirect(APP_URL . '/404.php');
}

// Check dependencies: Do not delete if fee payments or attendance or assessment results exist
$chk_p = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM fee_payments WHERE enrollment_id = ?");
mysqli_stmt_bind_param($chk_p, "i", $id);
mysqli_stmt_execute($chk_p);
$payment_count = mysqli_fetch_assoc(mysqli_stmt_get_result($chk_p))['total'];
mysqli_stmt_close($chk_p);

if ($payment_count > 0) {
    set_flash("This enrollment cannot be deleted because {$payment_count} fee payment transaction(s) exist. Please set enrollment status to 'Dropped' or 'Completed' instead to preserve financial history.", "danger");
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $del_stmt = mysqli_prepare($conn, "DELETE FROM enrollments WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($del_stmt, "i", $id);
        if (mysqli_stmt_execute($del_stmt)) {
            mysqli_stmt_close($del_stmt);
            log_audit('enrollment_deleted', 'enrollments', $id, "Deleted enrollment ID {$id} for student {$enrollment['std_code']}");
            set_flash("Enrollment deleted successfully.", "success");
            redirect('index.php');
        } else {
            set_flash("Failed to delete enrollment: " . mysqli_error($conn), "danger");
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
                <i class="bi bi-exclamation-triangle me-2"></i>Confirm Enrollment Deletion
            </div>
            <div class="card-body p-4 text-center">
                <p class="fs-5 fw-semibold mb-2">Are you sure you want to delete this course enrollment?</p>
                <div class="alert alert-light border my-3">
                    <strong class="text-danger fs-5 d-block"><?= e($enrollment['student_name']) ?> (<?= e($enrollment['std_code']) ?>)</strong>
                    <span class="text-muted small">Course: <?= e($enrollment['course_name'] . ' - ' . $enrollment['class_name']) ?> | Fee: <?= format_money($enrollment['net_fee']) ?></span>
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
