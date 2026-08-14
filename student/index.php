<?php
/**
 * Educational Center Management System
 * Student Portal Dashboard - Home
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
if (current_user_role() !== 'student') {
    redirect(APP_URL . '/index.php');
}

$student_id = current_student_id();
if (!$student_id) {
    echo "<h1>Error</h1><p>Your portal login user account is not linked to a Student record. Please contact the administrator.</p>";
    exit;
}

// Fetch Student Profile
$student_info = null;
$stmt = mysqli_prepare($conn, "SELECT * FROM `students` WHERE `id` = ? LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $student_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $student_info = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

// Fetch Active Enrollments and calculated finances
$enrollments = [];
$total_fees = 0.00;
$total_paid = 0.00;
$total_remaining = 0.00;

$stmt_en = mysqli_prepare($conn, "SELECT e.*, co.name AS course_name, c.class_name, c.room, c.days, c.time,
                                         COALESCE((SELECT SUM(fp.amount) FROM fee_payments fp WHERE fp.enrollment_id = e.id AND fp.status = 'active'), 0.00) AS amount_paid
                                  FROM enrollments e
                                  JOIN classes c ON e.class_id = c.id
                                  JOIN courses co ON c.course_id = co.id
                                  WHERE e.student_id = ? AND e.status = 'active'");
if ($stmt_en) {
    mysqli_stmt_bind_param($stmt_en, "i", $student_id);
    mysqli_stmt_execute($stmt_en);
    $res = mysqli_stmt_get_result($stmt_en);
    while ($row = mysqli_fetch_assoc($res)) {
        $row['paid'] = (float)$row['amount_paid'];
        $row['remaining'] = max(0.00, (float)$row['net_fee'] - $row['paid']);
        $enrollments[] = $row;

        $total_fees += (float)$row['net_fee'];
        $total_paid += $row['paid'];
        $total_remaining += $row['remaining'];
    }
    mysqli_stmt_close($stmt_en);
}

// Fetch Overall Attendance Statistics
$total_marked = 0;
$total_present = 0;
$total_late = 0;
$total_absent = 0;
$total_excused = 0;

$att_stmt = mysqli_prepare($conn, "SELECT status, COUNT(*) AS count_val FROM `attendance` WHERE `student_id` = ? GROUP BY `status`");
if ($att_stmt) {
    mysqli_stmt_bind_param($att_stmt, "i", $student_id);
    mysqli_stmt_execute($att_stmt);
    $res = mysqli_stmt_get_result($att_stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $st = $row['status'];
        $c = (int)$row['count_val'];
        if ($st === 'present') $total_present = $c;
        elseif ($st === 'late') $total_late = $c;
        elseif ($st === 'absent') $total_absent = $c;
        elseif ($st === 'excused') $total_excused = $c;
    }
    mysqli_stmt_close($att_stmt);
}
$total_marked = $total_present + $total_late + $total_absent + $total_excused;
$denominator = $total_present + $total_late + $total_absent;
$attendance_percentage = $denominator > 0 ? (($total_present + $total_late) / $denominator) * 100 : 0.00;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h2 mb-1">Student Portal Dashboard</h1>
    <p class="text-muted small mb-0">Classes schedule, attendance metrics, assessment results, and fee balances.</p>
</div>

<div class="row g-4">
    <!-- Left Column: Classes Schedule & Attendance overview -->
    <div class="col-lg-8">
        <!-- Classes Card -->
        <div class="card mb-4">
            <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-calendar3-event me-2"></i>My Enrolled Active Classes</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Class</th>
                                <th>Schedule / Days</th>
                                <th>Time</th>
                                <th class="pe-4">Room</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($enrollments)): ?>
                                <?php foreach ($enrollments as $row): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark"><?= e($row['class_name']) ?></div>
                                            <span class="text-muted small"><?= e($row['course_name']) ?></span>
                                        </td>
                                        <td><span class="small fw-semibold"><?= e($row['days']) ?></span></td>
                                        <td><span class="small font-monospace"><?= e($row['time']) ?></span></td>
                                        <td class="pe-4"><span class="small"><?= e($row['room']) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-5 text-muted small">You are not actively enrolled in any academic class currently.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Attendance Stats Card -->
        <div class="card">
            <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-calendar-check me-2"></i>My Overall Attendance Metrics</div>
            <div class="card-body">
                <div class="row align-items-center">
                    <div class="col-md-5 text-center py-3 border-end">
                        <div class="display-5 fw-bold text-success mb-2"><?= number_format($attendance_percentage, 1) ?>%</div>
                        <span class="text-muted small d-block">AGGREGATE ATTENDANCE PERCENTAGE</span>
                        <span class="small text-muted">(Excluding Excused category from metrics)</span>
                    </div>
                    <div class="col-md-7 ps-md-5 py-2">
                        <div class="row g-3">
                            <div class="col-6">
                                <span class="text-muted small d-block">Days Present</span>
                                <span class="fw-bold text-success fs-5"><?= $total_present ?> Days</span>
                            </div>
                            <div class="col-6">
                                <span class="text-muted small d-block">Days Late</span>
                                <span class="fw-bold text-warning fs-5"><?= $total_late ?> Days</span>
                            </div>
                            <div class="col-6">
                                <span class="text-muted small d-block">Days Absent</span>
                                <span class="fw-bold text-danger fs-5"><?= $total_absent ?> Days</span>
                            </div>
                            <div class="col-6">
                                <span class="text-muted small d-block">Days Excused</span>
                                <span class="fw-bold text-info fs-5"><?= $total_excused ?> Days</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Personal Card & Fee balance due -->
    <div class="col-lg-4">
        <!-- Student Identity Summary -->
        <div class="card mb-4">
            <div class="card-body text-center py-4">
                <img src="<?= $student_info['photo'] ? APP_URL . '/' . $student_info['photo'] : APP_URL . '/images/placeholder.svg' ?>"
                     alt="Photo" class="rounded-circle border img-thumbnail mb-3" style="width: 110px; height: 130px; object-fit: cover;">
                <h5 class="fw-bold mb-1 text-dark"><?= e($student_info['full_name']) ?></h5>
                <span class="text-primary small fw-bold">Student ID: <?= e($student_info['student_id']) ?></span>

                <div class="border-top mt-4 pt-3 text-start small">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Father Name:</span>
                        <span class="fw-bold text-dark"><?= e($student_info['father_name']) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Phone Number:</span>
                        <span class="fw-bold text-dark"><?= e($student_info['phone'] ?: '-') ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Finances summary -->
        <div class="card">
            <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-wallet2 me-2"></i>My Fee Account Summary</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between py-3 small">
                        <span class="text-muted">Net Enrolled Fees:</span>
                        <span class="fw-bold"><?= format_money($total_fees) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between py-3 small text-success">
                        <span>Total Paid to Date:</span>
                        <span class="fw-bold"><?= format_money($total_paid) ?></span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between py-3 bg-danger-subtle text-danger">
                        <span class="fw-bold">Total Remaining Due:</span>
                        <span class="fw-bold fs-6"><?= format_money($total_remaining) ?></span>
                    </li>
                </ul>
                <div class="card-footer bg-white text-center py-3 border-top-0">
                    <a href="<?= APP_URL ?>/admin/students/view.php?id=<?= $student_id ?>" class="btn btn-sm btn-outline-primary w-100">
                        <i class="bi bi-person-lines-fill me-1"></i>View Full Profile Details
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
