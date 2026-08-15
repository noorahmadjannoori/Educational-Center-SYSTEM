<?php
/**
 * Educational Center Management System
 * New Student Course Enrollment Form
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('enrollments_add');

$pre_student_id = (int)($_GET['student_id'] ?? 0);

$errors = [];
$student_id = $pre_student_id;
$class_id = 0;
$enrollment_date = date('Y-m-d');
$discount = 0.00;
$status = 'active';
$notes = '';

// Fetch active students
$students = [];
$s_res = mysqli_query($conn, "SELECT id, student_id, full_name, father_name FROM students WHERE status = 'active' ORDER BY full_name ASC");
while ($s = mysqli_fetch_assoc($s_res)) {
    $students[] = $s;
}

// Fetch active classes with course fee info
$classes = [];
$c_res = mysqli_query($conn, "SELECT cl.id, cl.class_name, cl.room, cl.days, cl.time, co.name AS course_name, co.fee AS default_fee, d.name AS dept_name, t.full_name AS teacher_name
                              FROM classes cl
                              JOIN courses co ON cl.course_id = co.id
                              JOIN departments d ON co.department_id = d.id
                              LEFT JOIN teachers t ON cl.teacher_id = t.id
                              WHERE cl.status = 'active'
                              ORDER BY co.name ASC, cl.class_name ASC");
while ($c = mysqli_fetch_assoc($c_res)) {
    $classes[] = $c;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = __('csrf_token_invalid');
    } else {
        $student_id = (int)($_POST['student_id'] ?? 0);
        $class_id = (int)($_POST['class_id'] ?? 0);
        $enrollment_date = trim($_POST['enrollment_date'] ?? date('Y-m-d'));
        $discount = (float)($_POST['discount'] ?? 0);
        $status = trim($_POST['status'] ?? 'active');
        $notes = trim($_POST['notes'] ?? '');

        if ($student_id <= 0) {
            $errors[] = "Please select a student to enroll.";
        }
        if ($class_id <= 0) {
            $errors[] = "Please select a teaching class group.";
        }
        if (empty($enrollment_date)) {
            $errors[] = "Enrollment date is required.";
        }
        if ($discount < 0) {
            $errors[] = "Discount cannot be negative.";
        }

        // Check if student already has an active enrollment in this exact class
        if ($student_id > 0 && $class_id > 0) {
            $chk = mysqli_prepare($conn, "SELECT id FROM enrollments WHERE student_id = ? AND class_id = ? AND status = 'active' LIMIT 1");
            mysqli_stmt_bind_param($chk, "ii", $student_id, $class_id);
            mysqli_stmt_execute($chk);
            if (mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0) {
                $errors[] = "This student already has an active enrollment in the selected class group.";
            }
            mysqli_stmt_close($chk);
        }

        if (empty($errors)) {
            // Find base course fee for snapshotting
            $original_fee = 0.00;
            foreach ($classes as $cl) {
                if ($cl['id'] === $class_id) {
                    $original_fee = (float)$cl['default_fee'];
                    break;
                }
            }

            if ($discount > $original_fee) {
                $errors[] = "Discount (" . format_money($discount) . ") cannot exceed original base course fee (" . format_money($original_fee) . ").";
            } else {
                $net_fee = max(0.00, $original_fee - $discount);

                $stmt = mysqli_prepare($conn, "INSERT INTO enrollments (student_id, class_id, enrollment_date, original_fee, discount, net_fee, payment_status, status, notes) VALUES (?, ?, ?, ?, ?, ?, 'unpaid', ?, ?)");
                mysqli_stmt_bind_param($stmt, "iisdddss", $student_id, $class_id, $enrollment_date, $original_fee, $discount, $net_fee, $status, $notes);

                if (mysqli_stmt_execute($stmt)) {
                    $new_id = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmt);

                    log_audit('enrollment_created', 'enrollments', $new_id, "Enrolled student ID {$student_id} into class ID {$class_id} (Net fee: " . format_money($net_fee) . ")");
                    set_flash('success', "Student course enrollment completed successfully!");
                    redirect('index.php');
                } else {
                    $errors[] = "Database error: " . mysqli_error($conn);
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-bold"><i class="bi bi-journal-plus me-2 text-primary"></i>New Student Course Enrollment</h2>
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

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                    <div class="mb-3">
                        <label for="student_id" class="form-label fw-semibold">Select Student <span class="text-danger">*</span></label>
                        <select class="form-select" id="student_id" name="student_id" required>
                            <option value="0">-- Select Student --</option>
                            <?php foreach ($students as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $student_id === $s['id'] ? 'selected' : '' ?>><?= e($s['student_id'] . ' - ' . $s['full_name'] . ' (' . $s['father_name'] . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="class_id" class="form-label fw-semibold">Select Course & Teaching Class Group <span class="text-danger">*</span></label>
                        <select class="form-select" id="class_id" name="class_id" required onchange="updateFeePreview()">
                            <option value="0" data-fee="0">-- Select Teaching Class Group --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= $c['id'] ?>" data-fee="<?= $c['default_fee'] ?>" <?= $class_id === $c['id'] ? 'selected' : '' ?>>
                                    <?= e($c['dept_name'] . ' → ' . $c['course_name'] . ' → ' . $c['class_name'] . ' (' . format_money($c['default_fee']) . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Fee Calculator Box -->
                    <div class="alert alert-light border p-3 mb-3">
                        <div class="row align-items-center text-center">
                            <div class="col-md-4 border-end">
                                <span class="text-muted small d-block">Original Base Course Fee</span>
                                <span class="fw-bold text-dark fs-6" id="preview_original_fee">0.00 AFN</span>
                            </div>
                            <div class="col-md-4 border-end">
                                <span class="text-muted small d-block">Flat Discount Amount</span>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm text-center fw-bold text-danger my-1" id="discount" name="discount" value="<?= e($discount) ?>" oninput="updateFeePreview()">
                            </div>
                            <div class="col-md-4">
                                <span class="text-muted small d-block">Agreed Final Net Fee</span>
                                <span class="fw-bold text-success fs-5" id="preview_net_fee">0.00 AFN</span>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="enrollment_date" class="form-label fw-semibold">Enrollment Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="enrollment_date" name="enrollment_date" value="<?= e($enrollment_date) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label fw-semibold">Enrollment Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                                <option value="dropped" <?= $status === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label fw-semibold">Remarks / Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Optional notes..."><?= e($notes) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Confirm & Save Enrollment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function updateFeePreview() {
    var classSelect = document.getElementById('class_id');
    var selectedOption = classSelect.options[classSelect.selectedIndex];
    var baseFee = parseFloat(selectedOption.getAttribute('data-fee') || 0);
    var discountInput = parseFloat(document.getElementById('discount').value || 0);

    var netFee = Math.max(0, baseFee - discountInput);

    document.getElementById('preview_original_fee').innerText = baseFee.toFixed(2) + ' AFN';
    document.getElementById('preview_net_fee').innerText = netFee.toFixed(2) + ' AFN';
}
updateFeePreview();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
