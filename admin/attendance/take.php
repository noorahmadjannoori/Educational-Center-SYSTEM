<?php
/**
 * Educational Center Management System
 * Record Class Daily Student Attendance (Bulk entry & update)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('attendance_add');

$class_id = (int)($_GET['class_id'] ?? ($_POST['class_id'] ?? 0));
$attendance_date = $_GET['attendance_date'] ?? ($_POST['attendance_date'] ?? date('Y-m-d'));

// Check scope if user is Teacher
if (current_user_role() === 'teacher') {
    $teacher_id = current_teacher_id();
    if ($class_id > 0) {
        $stmt_verify = mysqli_prepare($conn, "SELECT id FROM classes WHERE id = ? AND teacher_id = ? AND status = 'active' LIMIT 1");
        mysqli_stmt_bind_param($stmt_verify, "ii", $class_id, $teacher_id);
        mysqli_stmt_execute($stmt_verify);
        mysqli_stmt_store_result($stmt_verify);
        $owned = (mysqli_stmt_num_rows($stmt_verify) > 0);
        mysqli_stmt_close($stmt_verify);
        if (!$owned) {
            set_flash("Access Denied: You cannot take attendance for classes not assigned to you.", "danger");
            redirect("index.php");
        }
    }
}

$class_info = null;
if ($class_id > 0) {
    $stmt_c = mysqli_prepare($conn, "SELECT c.*, co.name AS course_name FROM classes c JOIN courses co ON c.course_id = co.id WHERE c.id = ? AND c.status = 'active' LIMIT 1");
    mysqli_stmt_bind_param($stmt_c, "i", $class_id);
    mysqli_stmt_execute($stmt_c);
    $res_c = mysqli_stmt_get_result($stmt_c);
    $class_info = mysqli_fetch_assoc($res_c);
    mysqli_stmt_close($stmt_c);
}

$errors = [];
$students = [];

if ($class_id > 0 && $class_info) {
    // Validate date (not future)
    if (strtotime($attendance_date) > strtotime(date('Y-m-d'))) {
        $errors[] = "Attendance cannot be recorded for a future date.";
    }

    if (empty($errors)) {
        // Load enrolled students
        $sql_st = "SELECT e.id AS enrollment_id, s.id AS student_db_id, s.student_id, s.full_name, s.father_name,
                          (SELECT id FROM attendance a WHERE a.enrollment_id = e.id AND a.attendance_date = ?) AS att_id,
                          (SELECT status FROM attendance a WHERE a.enrollment_id = e.id AND a.attendance_date = ?) AS att_status,
                          (SELECT remarks FROM attendance a WHERE a.enrollment_id = e.id AND a.attendance_date = ?) AS att_remarks
                   FROM enrollments e
                   JOIN students s ON e.student_id = s.id
                   WHERE e.class_id = ? AND e.status = 'active'
                   ORDER BY s.student_id ASC";
        $stmt_st = mysqli_prepare($conn, $sql_st);
        mysqli_stmt_bind_param($stmt_st, "sssi", $attendance_date, $attendance_date, $attendance_date, $class_id);
        mysqli_stmt_execute($stmt_st);
        $res_st = mysqli_stmt_get_result($stmt_st);
        while ($row = mysqli_fetch_assoc($res_st)) {
            $students[] = $row;
        }
        mysqli_stmt_close($stmt_st);
    }
}

// Bulk Save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF verification failed.";
    }

    $statuses = $_POST['status'] ?? [];
    $remarks_array = $_POST['remarks'] ?? [];

    if (empty($students)) {
        $errors[] = "No active enrolled students to mark.";
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            $user_id = current_user_id();

            foreach ($students as $st) {
                $enroll_id = $st['enrollment_id'];
                $st_db_id = $st['student_db_id'];

                // Get selected status and remarks
                $st_status = $statuses[$enroll_id] ?? 'present';
                $st_remarks = trim($remarks_array[$enroll_id] ?? '');

                if (!in_array($st_status, ['present', 'absent', 'late', 'excused'])) {
                    $st_status = 'present';
                }

                if ($st['att_id']) {
                    // Update
                    $stmt_up = mysqli_prepare($conn, "UPDATE attendance SET status = ?, remarks = ?, marked_by = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                    $att_rec_id = $st['att_id'];
                    mysqli_stmt_bind_param($stmt_up, "ssii", $st_status, $st_remarks, $user_id, $att_rec_id);
                    mysqli_stmt_execute($stmt_up);
                    mysqli_stmt_close($stmt_up);
                } else {
                    // Insert
                    $stmt_in = mysqli_prepare($conn, "INSERT INTO attendance (enrollment_id, class_id, student_id, attendance_date, status, remarks, marked_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    mysqli_stmt_bind_param($stmt_in, "iiisssi", $enroll_id, $class_id, $st_db_id, $attendance_date, $st_status, $st_remarks, $user_id);
                    mysqli_stmt_execute($stmt_in);
                    mysqli_stmt_close($stmt_in);
                }
            }

            mysqli_commit($conn);
            log_audit("attendance_recorded", "attendance", $class_id, "Recorded attendance for class: " . $class_info['class_name'] . " on date: " . $attendance_date);
            set_flash("Class attendance successfully saved.", "success");
            redirect("index.php?class_id=" . $class_id . "&from_date=" . $attendance_date . "&to_date=" . $attendance_date);

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Database transaction failed: " . $e->getMessage();
        }
    }
}

// Fetch all available active classes for loading dropdown
$class_sql = "SELECT c.id, c.class_name, co.name AS course_name FROM classes c JOIN courses co ON c.course_id = co.id WHERE c.status = 'active'";
if (current_user_role() === 'teacher') {
    $class_sql .= " AND c.teacher_id = " . (int)current_teacher_id();
}
$class_sql .= " ORDER BY c.class_name ASC";
$classes_list = mysqli_query($conn, $class_sql);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to Logs</a>
    <h2 class="h3 mb-0">Record / Take Class Attendance</h2>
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

<!-- Class & Date Selection Card -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label font-bold text-dark">Class / Course <span class="text-danger">*</span></label>
                <select name="class_id" class="form-select" required>
                    <option value="">-- Select Class to load --</option>
                    <?php mysqli_data_seek($classes_list, 0); ?>
                    <?php while ($cl = mysqli_fetch_assoc($classes_list)): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($class_id === (int)$cl['id']) ? 'selected' : '' ?>><?= e($cl['class_name']) ?> (<?= e($cl['course_name']) ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label font-bold text-dark">Attendance Date <span class="text-danger">*</span></label>
                <input type="date" name="attendance_date" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= e($attendance_date) ?>" required>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-cloud-arrow-down me-1"></i>Load Student List</button>
            </div>
        </form>
    </div>
</div>

<?php if ($class_id > 0 && $class_info): ?>
    <form method="POST">
        <?php csrf_field(); ?>
        <input type="hidden" name="class_id" value="<?= $class_id ?>">
        <input type="hidden" name="attendance_date" value="<?= e($attendance_date) ?>">

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div>
                    <span class="fw-bold text-dark"><i class="bi bi-people me-1"></i>Attendance Roster for: <?= e($class_info['class_name']) ?> (<?= e($class_info['course_name']) ?>)</span>
                    <span class="d-block text-muted small mt-1">Date: <strong><?= format_date($attendance_date) ?></strong></span>
                </div>
                <!-- Convenience Mark All Button -->
                <button type="button" class="btn btn-sm btn-outline-success" onclick="markAllPresent()"><i class="bi bi-check-all me-1"></i>Mark All Present</button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">Student ID</th>
                                <th>Student Name</th>
                                <th>Father Name</th>
                                <th>Attendance Status</th>
                                <th class="pe-4">Remarks / Excuse Reason</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($students)): ?>
                                <?php foreach ($students as $st): ?>
                                    <?php
                                    $en_id = $st['enrollment_id'];
                                    // Default to present if not marked previously
                                    $current_status = $st['att_status'] ?? 'present';
                                    ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary"><?= e($st['student_id']) ?></td>
                                        <td class="fw-bold text-dark"><?= e($st['full_name']) ?></td>
                                        <td><?= e($st['father_name']) ?></td>
                                        <td>
                                            <div class="d-flex gap-3">
                                                <div class="form-check">
                                                    <input class="form-check-input status-radio-present" type="radio" name="status[<?= $en_id ?>]" value="present" id="p_<?= $en_id ?>" <?= ($current_status === 'present') ? 'checked' : '' ?>>
                                                    <label class="form-check-label text-success fw-semibold" for="p_<?= $en_id ?>"><?= __('present') ?></label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="status[<?= $en_id ?>]" value="absent" id="a_<?= $en_id ?>" <?= ($current_status === 'absent') ? 'checked' : '' ?>>
                                                    <label class="form-check-label text-danger fw-semibold" for="a_<?= $en_id ?>"><?= __('absent') ?></label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="status[<?= $en_id ?>]" value="late" id="l_<?= $en_id ?>" <?= ($current_status === 'late') ? 'checked' : '' ?>>
                                                    <label class="form-check-label text-warning fw-semibold" for="l_<?= $en_id ?>"><?= __('late') ?></label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="status[<?= $en_id ?>]" value="excused" id="e_<?= $en_id ?>" <?= ($current_status === 'excused') ? 'checked' : '' ?>>
                                                    <label class="form-check-label text-info fw-semibold" for="e_<?= $en_id ?>"><?= __('excused') ?></label>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="pe-4">
                                            <input type="text" name="remarks[<?= $en_id ?>]" class="form-control form-control-sm" placeholder="e.g. Traffic, sick leave..." value="<?= e($st['att_remarks'] ?? '') ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">No actively enrolled students are registered in this class.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white text-end py-3 border-top">
                <a href="index.php" class="btn btn-outline-secondary me-2">Cancel</a>
                <button type="submit" name="save_attendance" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i>Save Attendance Log</button>
            </div>
        </div>
    </form>
<?php endif; ?>

<script>
function markAllPresent() {
    var presentRadios = document.querySelectorAll('.status-radio-present');
    presentRadios.forEach(function(radio) {
        radio.checked = true;
    });
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
