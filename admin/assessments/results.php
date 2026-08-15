<?php
/**
 * Educational Center Management System
 * View Assessment Results (Competition tie-handling rank computation)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('results_view');

$id = (int)($_GET['id'] ?? 0);

$stmt_fetch = mysqli_prepare($conn, "SELECT a.*, c.class_name, co.name AS course_name, t.full_name AS teacher_name
                                     FROM assessments a
                                     JOIN classes c ON a.class_id = c.id
                                     JOIN courses co ON c.course_id = co.id
                                     LEFT JOIN teachers t ON a.teacher_id = t.id
                                     WHERE a.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_fetch, "i", $id);
mysqli_stmt_execute($stmt_fetch);
$res = mysqli_stmt_get_result($stmt_fetch);
$assessment = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt_fetch);

if (!$assessment) {
    redirect(APP_URL . '/404.php');
}

// Fetch results, present students sorted by marks DESC first
$results = [];
$stmt_res = mysqli_prepare($conn, "SELECT ar.*, s.student_id, s.full_name AS student_name, s.father_name
                                   FROM assessment_results ar
                                   JOIN students s ON ar.student_id = s.id
                                   WHERE ar.assessment_id = ?
                                   ORDER BY ar.attendance_status ASC, ar.marks DESC, s.student_id ASC");
mysqli_stmt_bind_param($stmt_res, "i", $id);
mysqli_stmt_execute($stmt_res);
$res_result = mysqli_stmt_get_result($stmt_res);
while ($row = mysqli_fetch_assoc($res_result)) {
    $results[] = $row;
}
mysqli_stmt_close($stmt_res);

// Dynamic Grade, Percentage, and Standard Competition Ranking calculation on-the-fly!
$ranked_results = [];
$rank_counter = 0;
$actual_rank = 1;
$prev_marks = null;

foreach ($results as $r) {
    if ($r['attendance_status'] === 'absent') {
        $r['pct'] = 0.00;
        $r['grade'] = 'Absent';
        $r['status_val'] = 'Absent';
        $r['rank'] = '-';
    } else {
        $r['pct'] = ((float)$r['marks'] / (float)$assessment['total_marks']) * 100;

        // Calculate Grade from config boundaries
        $calculated_grade = 'F';
        $status_val = 'Failed';
        $calc_pct = $r['pct'];
        global $GRADE_SYSTEM;
        foreach ($GRADE_SYSTEM as $gr => $range) {
            if ($calc_pct >= $range['min'] && $calc_pct <= $range['max']) {
                $calculated_grade = $gr;
                $status_val = $range['status'];
                break;
            }
        }
        $r['grade'] = $calculated_grade;
        $r['status_val'] = $status_val;

        // Competition Tie-handling rank check
        $rank_counter++;
        $current_marks = (float)$r['marks'];
        if ($prev_marks !== null && $current_marks === $prev_marks) {
            // Tie -> retains same rank
            $r['rank'] = $actual_rank;
        } else {
            // Break tie -> rank matches current seen counter
            $actual_rank = $rank_counter;
            $r['rank'] = $actual_rank;
        }
        $prev_marks = $current_marks;
    }
    $ranked_results[] = $r;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 print-hide">
    <div>
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to Assessments</a>
        <h2 class="h3 mb-0">Evaluation Results: <?= e($assessment['title']) ?></h2>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print();" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print results</button>
        <?php if (has_permission('results_add')): ?>
            <a href="marks.php?id=<?= $id ?>" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i>Re-enter Marks</a>
        <?php endif; ?>
    </div>
</div>

<!-- Header Details Card -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-info-circle me-1"></i>Assessment context</div>
    <div class="card-body py-1 small">
        <div class="row py-3">
            <div class="col-sm-4 border-end">
                <span class="text-muted d-block small">Class Name</span>
                <span class="fw-bold text-dark fs-6"><?= e($assessment['class_name']) ?></span>
            </div>
            <div class="col-sm-4 border-end ps-sm-4">
                <span class="text-muted d-block small">Course Program</span>
                <span class="fw-semibold text-dark fs-6"><?= e($assessment['course_name']) ?></span>
            </div>
            <div class="col-sm-4 ps-sm-4">
                <span class="text-muted d-block small">Assigned Teacher</span>
                <span class="fw-semibold text-dark fs-6"><?= e($assessment['teacher_name'] ?: 'None') ?></span>
            </div>
        </div>
        <div class="row border-top py-3">
            <div class="col-sm-4 border-end">
                <span class="text-muted d-block small">Assessment Type</span>
                <span class="fw-bold text-uppercase text-muted"><?= e($assessment['assessment_type']) ?></span>
            </div>
            <div class="col-sm-4 border-end ps-sm-4">
                <span class="text-muted d-block small">Assessment Date</span>
                <span class="fw-semibold text-dark"><?= format_date($assessment['assessment_date']) ?></span>
            </div>
            <div class="col-sm-4 ps-sm-4">
                <span class="text-muted d-block small">Standard Maximum Marks</span>
                <span class="fw-bold text-primary fs-6"><?= (float)$assessment['total_marks'] ?> Marks</span>
            </div>
        </div>
    </div>
</div>

<!-- Results Table -->
<div class="card shadow-sm">
    <div class="card-header bg-white py-3 fw-bold text-dark d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-1"></i>Student Grades & Standings</span>
        <span class="badge bg-secondary"><?= count($ranked_results) ?> Students Graded</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-4">Rank</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Father Name</th>
                        <th>Obtained Marks</th>
                        <th>Percentage</th>
                        <th>Grade</th>
                        <th>Status</th>
                        <th class="pe-4">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($ranked_results)): ?>
                        <?php foreach ($ranked_results as $row): ?>
                            <tr>
                                <td class="ps-4 fw-bold">
                                    <?php if ($row['rank'] === '-'): ?>
                                        <span class="text-muted">-</span>
                                    <?php elseif ($row['rank'] == 1): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-trophy-fill me-1"></i>1st</span>
                                    <?php elseif ($row['rank'] == 2): ?>
                                        <span class="badge bg-light text-dark border">2nd</span>
                                    <?php elseif ($row['rank'] == 3): ?>
                                        <span class="badge bg-light text-dark border">3rd</span>
                                    <?php else: ?>
                                        <span class="text-muted"><?= $row['rank'] ?>th</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold text-primary"><?= e($row['student_id']) ?></td>
                                <td class="fw-bold text-dark"><?= e($row['student_name']) ?></td>
                                <td><?= e($row['father_name']) ?></td>
                                <td class="fw-bold">
                                    <?php if ($row['attendance_status'] === 'absent'): ?>
                                        <span class="text-danger small fw-semibold">Absent</span>
                                    <?php else: ?>
                                        <?= (float)$row['marks'] ?> / <?= (float)$assessment['total_marks'] ?>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold">
                                    <?php if ($row['attendance_status'] === 'absent'): ?>
                                        -
                                    <?php else: ?>
                                        <?= number_format($row['pct'], 1) ?>%
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?= ($row['grade'] === 'F' || $row['grade'] === 'Absent') ? 'danger' : 'success' ?>"><?= $row['grade'] ?></span>
                                </td>
                                <td>
                                    <?php if ($row['status_val'] === 'Passed'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2">Passed</span>
                                    <?php elseif ($row['status_val'] === 'Failed'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2">Failed</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-muted border border-secondary-subtle px-2">Absent</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-muted small"><?= e($row['remarks'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">No student results or evaluations have been recorded for this assessment yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
