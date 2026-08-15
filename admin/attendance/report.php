<?php
/**
 * Educational Center Management System
 * Attendance Reports & Aggregations (Class & Student level summaries)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('attendance_report');

$class_filter = (int)($_GET['class_id'] ?? 0);
$month_filter = (int)($_GET['month'] ?? date('m'));
$year_filter = (int)($_GET['year'] ?? date('Y'));

$students_summary = [];

if ($class_filter > 0) {
    // Fetch all active/historical enrolled students of this class
    $sql = "SELECT e.id AS enrollment_id, s.id AS student_db_id, s.student_id, s.full_name, s.father_name
            FROM enrollments e
            JOIN students s ON e.student_id = s.id
            WHERE e.class_id = ?
            ORDER BY s.student_id ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $class_filter);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);

    while ($st = mysqli_fetch_assoc($res)) {
        $en_id = $st['enrollment_id'];

        // Sum counts for the selected month/year
        $stmt_counts = mysqli_prepare($conn, "SELECT status, COUNT(*) AS count_val
                                             FROM attendance
                                             WHERE enrollment_id = ?
                                               AND MONTH(attendance_date) = ?
                                               AND YEAR(attendance_date) = ?
                                             GROUP BY status");
        mysqli_stmt_bind_param($stmt_counts, "iii", $en_id, $month_filter, $year_filter);
        mysqli_stmt_execute($stmt_counts);
        $res_counts = mysqli_stmt_get_result($stmt_counts);

        $p = 0; $l = 0; $ab = 0; $ex = 0;
        while ($cnt_row = mysqli_fetch_assoc($res_counts)) {
            $st_val = $cnt_row['status'];
            $c_val = (int)$cnt_row['count_val'];
            if ($st_val === 'present') $p = $c_val;
            elseif ($st_val === 'late') $l = $c_val;
            elseif ($st_val === 'absent') $ab = $c_val;
            elseif ($st_val === 'excused') $ex = $c_val;
        }
        mysqli_stmt_close($stmt_counts);

        $total_marked = $p + $l + $ab + $ex;
        $denominator = $p + $l + $ab;
        $pct = $denominator > 0 ? (($p + $l) / $denominator) * 100 : 0.00;

        $st['present'] = $p;
        $st['late'] = $l;
        $st['absent'] = $ab;
        $st['excused'] = $ex;
        $st['total_marked'] = $total_marked;
        $st['pct'] = $pct;

        $students_summary[] = $st;
    }
    mysqli_stmt_close($stmt);
}

// Fetch class dropdown options based on teacher role scope
$class_sql = "SELECT c.id, c.class_name, co.name AS course_name FROM classes c JOIN courses co ON c.course_id = co.id WHERE c.status = 'active'";
if (current_user_role() === 'teacher') {
    $class_sql .= " AND c.teacher_id = " . (int)current_teacher_id();
}
$class_sql .= " ORDER BY c.class_name ASC";
$classes_list = mysqli_query($conn, $class_sql);

$months = [1=>'January','February','March','April','May','June','July','August','September','October','November','December'];
$years = range(date('Y') - 4, date('Y') + 1);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 print-hide">
    <div>
        <h2 class="h3 mb-0">Attendance Reports & Summaries</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/index.php"><?= __('dashboard') ?></a></li>
                <li class="breadcrumb-item"><a href="index.php"><?= __('attendance') ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Reports</li>
            </ol>
        </nav>
    </div>
    <button onclick="window.print();" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print Report</button>
</div>

<!-- Filters Card -->
<div class="card shadow-sm mb-4 print-hide">
    <div class="card-header bg-white fw-bold"><i class="bi bi-funnel me-1"></i>Select Parameters</div>
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-5">
                <label class="form-label small text-muted">Class / Course <span class="text-danger">*</span></label>
                <select name="class_id" class="form-select" required>
                    <option value="">-- Select Class --</option>
                    <?php mysqli_data_seek($classes_list, 0); ?>
                    <?php while ($cl = mysqli_fetch_assoc($classes_list)): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($class_filter === (int)$cl['id']) ? 'selected' : '' ?>><?= e($cl['class_name']) ?> (<?= e($cl['course_name']) ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Month</label>
                <select name="month" class="form-select">
                    <?php foreach ($months as $m_num => $m_name): ?>
                        <option value="<?= $m_num ?>" <?= ($month_filter === $m_num) ? 'selected' : '' ?>><?= $m_name ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Year</label>
                <select name="year" class="form-select">
                    <?php foreach ($years as $yr): ?>
                        <option value="<?= $yr ?>" <?= ($year_filter === $yr) ? 'selected' : '' ?>><?= $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-circle me-1"></i>Generate</button>
            </div>
        </form>
    </div>
</div>

<?php if ($class_filter > 0): ?>
    <!-- Report Content -->
    <div class="card shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold text-dark mb-1">Monthly Attendance Summary</h5>
                <span class="text-muted small">Period: <strong><?= $months[$month_filter] . ' ' . $year_filter ?></strong></span>
            </div>
            <span class="badge bg-secondary"><?= count($students_summary) ?> Students</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th class="ps-4">Student ID</th>
                            <th>Student Name</th>
                            <th>Father Name</th>
                            <th>Present</th>
                            <th>Late</th>
                            <th>Absent</th>
                            <th>Excused</th>
                            <th>Total Days</th>
                            <th class="pe-4 text-end">Attendance %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($students_summary)): ?>
                            <?php foreach ($students_summary as $st): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-primary"><?= e($st['student_id']) ?></td>
                                    <td class="fw-bold text-dark"><?= e($st['full_name']) ?></td>
                                    <td><?= e($st['father_name']) ?></td>
                                    <td class="text-success fw-bold"><?= $st['present'] ?></td>
                                    <td class="text-warning fw-bold"><?= $st['late'] ?></td>
                                    <td class="text-danger fw-bold"><?= $st['absent'] ?></td>
                                    <td class="text-info fw-bold"><?= $st['excused'] ?></td>
                                    <td class="fw-semibold"><?= $st['total_marked'] ?> Days</td>
                                    <td class="pe-4 text-end fw-bold <?= ($st['pct'] >= 75) ? 'text-success' : 'text-danger' ?>">
                                        <?= number_format($st['pct'], 1) ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-4 text-muted">No students are actively enrolled in this class.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info py-4 text-center">
        <i class="bi bi-info-circle fs-3 d-block mb-2"></i>
        <span>Please select a Class and Period to generate the attendance summary report.</span>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
