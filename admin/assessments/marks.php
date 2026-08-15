<?php
/**
 * Educational Center Management System
 * Enter / Record Student Marks (Bulk entry with transaction processing)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('results_add');

$id = (int)($_GET['id'] ?? ($_POST['assessment_id'] ?? 0));

$stmt_fetch = mysqli_prepare($conn, "SELECT a.*, c.class_name, co.name AS course_name
                                     FROM assessments a
                                     JOIN classes c ON a.class_id = c.id
                                     JOIN courses co ON c.course_id = co.id
                                     WHERE a.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_fetch, "i", $id);
mysqli_stmt_execute($stmt_fetch);
$res = mysqli_stmt_get_result($stmt_fetch);
$assessment = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt_fetch);

if (!$assessment) {
    redirect(APP_URL . '/404.php');
}

// Verify class ownership for Teacher role
if (current_user_role() === 'teacher') {
    $teacher_id = current_teacher_id();
    if ($assessment['teacher_id'] != $teacher_id) {
        set_flash("Access Denied: You can only record evaluation marks for classes assigned to you.", "danger");
        redirect("index.php");
    }
}

$errors = [];
$students = [];

// Fetch enrolled active students and load existing grades/results if marked
$sql_st = "SELECT e.id AS enrollment_id, s.id AS student_db_id, s.student_id, s.full_name, s.father_name,
                  (SELECT id FROM assessment_results ar WHERE ar.assessment_id = ? AND ar.enrollment_id = e.id) AS result_id,
                  (SELECT marks FROM assessment_results ar WHERE ar.assessment_id = ? AND ar.enrollment_id = e.id) AS marks,
                  (SELECT attendance_status FROM assessment_results ar WHERE ar.assessment_id = ? AND ar.enrollment_id = e.id) AS att_status,
                  (SELECT remarks FROM assessment_results ar WHERE ar.assessment_id = ? AND ar.enrollment_id = e.id) AS remarks
           FROM enrollments e
           JOIN students s ON e.student_id = s.id
           WHERE e.class_id = ? AND e.status = 'active'
           ORDER BY s.student_id ASC";
$stmt_st = mysqli_prepare($conn, $sql_st);
mysqli_stmt_bind_param($stmt_st, "iiiii", $id, $id, $id, $id, $assessment['class_id']);
mysqli_stmt_execute($stmt_st);
$res_st = mysqli_stmt_get_result($stmt_st);
while ($row = mysqli_fetch_assoc($res_st)) {
    $students[] = $row;
}
mysqli_stmt_close($stmt_st);

// Bulk Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF verification failed.";
    }

    $marks_array = $_POST['marks'] ?? [];
    $att_statuses = $_POST['att_status'] ?? [];
    $remarks_array = $_POST['remarks'] ?? [];
    $max_marks = (float)$assessment['total_marks'];

    // Pre-validation of Marks bounds
    foreach ($students as $st) {
        $en_id = $st['enrollment_id'];
        $att_st = $att_statuses[$en_id] ?? 'present';

        if ($att_st === 'present') {
            if (!isset($marks_array[$en_id]) || trim($marks_array[$en_id]) === '') {
                $errors[] = "Marks value is required for present student: " . $st['full_name'];
            } else {
                $m_val = (float)$marks_array[$en_id];
                if ($m_val < 0 || $m_val > $max_marks) {
                    $errors[] = "Marks for " . $st['full_name'] . " must be between 0 and " . $max_marks . ".";
                }
            }
        }
    }

    if (empty($students)) {
        $errors[] = "No active enrolled students to grade.";
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            $user_id = current_user_id();

            foreach ($students as $st) {
                $en_id = $st['enrollment_id'];
                $st_db_id = $st['student_db_id'];

                $st_att = $att_statuses[$en_id] ?? 'present';
                $st_marks = ($st_att === 'present') ? (float)$marks_array[$en_id] : null;
                $st_remarks = trim($remarks_array[$en_id] ?? '');

                if ($st['result_id']) {
                    // Update
                    $stmt_up = mysqli_prepare($conn, "UPDATE assessment_results SET marks = ?, attendance_status = ?, remarks = ?, entered_by = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $res_db_id = $st['result_id'];
                    mysqli_stmt_bind_param($stmt_up, "dssii", $st_marks, $st_att, $st_remarks, $user_id, $res_db_id);
                    mysqli_stmt_execute($stmt_up);
                    mysqli_stmt_close($stmt_up);
                } else {
                    // Insert
                    $stmt_in = mysqli_prepare($conn, "INSERT INTO assessment_results (assessment_id, enrollment_id, student_id, marks, attendance_status, remarks, entered_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_in, "iiidssi", $id, $en_id, $st_db_id, $st_marks, $st_att, $st_remarks, $user_id);
                    mysqli_stmt_execute($stmt_in);
                    mysqli_stmt_close($stmt_in);
                }
            }

            mysqli_commit($conn);
            log_audit("marks_recorded", "assessments", $id, "Recorded student marks for assessment: " . $assessment['title']);
            set_flash("Assessment evaluation marks saved successfully.", "success");
            redirect("results.php?id=" . $id);

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Database transaction failed: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    <h2 class="h3 mb-0">Record Student Marks / Grades</h2>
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

<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 fw-bold text-dark">
        <span><i class="bi bi-info-circle me-1"></i>Assessment context</span>
    </div>
    <ul class="list-group list-group-flush small">
        <li class="list-group-item d-flex justify-content-between py-3">
            <span class="text-muted">Assessment Title:</span>
            <span class="fw-bold text-dark"><?= e($assessment['title']) ?> (<?= e($assessment['assessment_type']) ?>)</span>
        </li>
        <li class="list-group-item d-flex justify-content-between py-3">
            <span class="text-muted">Class / Course:</span>
            <span class="fw-semibold text-dark"><?= e($assessment['class_name']) ?> (<?= e($assessment['course_name']) ?>)</span>
        </li>
        <li class="list-group-item d-flex justify-content-between py-3">
            <span class="text-muted">Maximum Standard Marks:</span>
            <span class="fw-bold text-primary"><?= (float)$assessment['total_marks'] ?> Marks</span>
        </li>
    </ul>
</div>

<form method="POST">
    <?php csrf_field(); ?>
    <input type="hidden" name="assessment_id" value="<?= $id ?>">

    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-list-ol me-1"></i>Student Marks Roster</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th class="ps-4">Student ID</th>
                            <th>Student Name</th>
                            <th>Father Name</th>
                            <th>Attendance Status</th>
                            <th>Marks (Out of <?= (float)$assessment['total_marks'] ?>)</th>
                            <th class="pe-4">Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($students)): ?>
                            <?php foreach ($students as $st): ?>
                                <?php
                                $en_id = $st['enrollment_id'];
                                $current_att = $st['att_status'] ?? 'present';
                                $current_marks = $st['marks'] !== null ? (float)$st['marks'] : '';
                                ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-primary"><?= e($st['student_id']) ?></td>
                                    <td class="fw-bold text-dark"><?= e($st['full_name']) ?></td>
                                    <td><?= e($st['father_name']) ?></td>
                                    <td>
                                        <select name="att_status[<?= $en_id ?>]" class="form-select form-select-sm status-select" data-en-id="<?= $en_id ?>" onchange="toggleMarksField(<?= $en_id ?>)">
                                            <option value="present" <?= ($current_att === 'present') ? 'selected' : '' ?>>Present</option>
                                            <option value="absent" <?= ($current_att === 'absent') ? 'selected' : '' ?>>Absent</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="<?= (float)$assessment['total_marks'] ?>" name="marks[<?= $en_id ?>]" id="marks_<?= $en_id ?>" class="form-control form-control-sm marks-input" style="max-width: 120px;" placeholder="e.g. 85.00" value="<?= $current_marks ?>" <?= ($current_att === 'absent') ? 'disabled' : '' ?>>
                                    </td>
                                    <td class="pe-4">
                                        <input type="text" name="remarks[<?= $en_id ?>]" class="form-control form-control-sm" placeholder="e.g. Good progress" value="<?= e($st['remarks'] ?? '') ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No actively enrolled students are registered in this class.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white text-end py-3 border-top">
            <a href="index.php" class="btn btn-outline-secondary me-2">Cancel</a>
            <button type="submit" name="save_marks" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i>Save Marks Roster</button>
        </div>
    </div>
</form>

<script>
function toggleMarksField(enId) {
    var select = document.querySelector('select[name="att_status[' + enId + ']"]');
    var marksInput = document.getElementById('marks_' + enId);
    if (select.value === 'absent') {
        marksInput.value = '';
        marksInput.disabled = true;
    } else {
        marksInput.disabled = false;
        marksInput.focus();
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
