<?php
/**
 * Educational Center Management System
 * Edit Student Course Enrollment
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('enrollments_edit');

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT e.*, s.student_id AS std_code, s.full_name AS student_name,
                                      co.name AS course_name, cl.class_name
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

$errors = [];
$discount = (float)$enrollment['discount'];
$status = $enrollment['status'];
$notes = $enrollment['notes'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = __('csrf_token_invalid');
    } else {
        $discount = (float)($_POST['discount'] ?? 0);
        $status = trim($_POST['status'] ?? 'active');
        $notes = trim($_POST['notes'] ?? '');

        $original_fee = (float)$enrollment['original_fee'];

        if ($discount < 0) {
            $errors[] = "Discount cannot be negative.";
        } elseif ($discount > $original_fee) {
            $errors[] = "Discount (" . format_money($discount) . ") cannot exceed original fee (" . format_money($original_fee) . ").";
        }

        if (empty($errors)) {
            $net_fee = max(0.00, $original_fee - $discount);

            $stmt = mysqli_prepare($conn, "UPDATE enrollments SET discount = ?, net_fee = ?, status = ?, notes = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ddssi", $discount, $net_fee, $status, $notes, $id);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                log_audit('enrollment_updated', 'enrollments', $id, "Updated enrollment ID {$id} for student {$enrollment['std_code']}");
                set_flash('success', "Enrollment updated successfully!");
                redirect('index.php');
            } else {
                $errors[] = "Failed to update enrollment: " . mysqli_error($conn);
                mysqli_stmt_close($stmt);
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-bold"><i class="bi bi-pencil me-2 text-primary"></i>Edit Course Enrollment</h2>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary">Back to Enrollments</a>
                </div>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="alert alert-light border mb-4">
                    <div class="row">
                        <div class="col-md-6 border-end">
                            <span class="text-muted small d-block">Student</span>
                            <strong class="text-dark d-block"><?= e($enrollment['student_name']) ?> (<?= e($enrollment['std_code']) ?>)</strong>
                        </div>
                        <div class="col-md-6">
                            <span class="text-muted small d-block">Course & Class</span>
                            <strong class="text-primary d-block"><?= e($enrollment['course_name'] . ' - ' . $enrollment['class_name']) ?></strong>
                        </div>
                    </div>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Original Course Fee (AFN)</label>
                            <input type="text" class="form-control bg-light fw-bold" value="<?= format_money($enrollment['original_fee']) ?>" readonly>
                        </div>
                        <div class="col-md-6">
                            <label for="discount" class="form-label fw-semibold">Flat Discount Amount (AFN)</label>
                            <input type="number" step="0.01" min="0" max="<?= $enrollment['original_fee'] ?>" class="form-control fw-bold text-danger" id="discount" name="discount" value="<?= e($discount) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="status" class="form-label fw-semibold">Enrollment Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="dropped" <?= $status === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label fw-semibold">Remarks / Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="3"><?= e($notes) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
