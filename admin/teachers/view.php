<?php
/**
 * Educational Center Management System
 * View Teacher Faculty Profile & Assigned Classes
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('teachers_view');

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM teachers WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$tch = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$tch) {
    redirect(APP_URL . '/404.php');
}

// Fetch assigned classes
$classes = [];
$stmt_c = mysqli_prepare($conn, "SELECT cl.*, co.name AS course_name, d.name AS department_name, COUNT(e.id) AS enrolled_students
                                 FROM classes cl
                                 JOIN courses co ON cl.course_id = co.id
                                 JOIN departments d ON co.department_id = d.id
                                 LEFT JOIN enrollments e ON cl.id = e.class_id AND e.status = 'active'
                                 WHERE cl.teacher_id = ?
                                 GROUP BY cl.id
                                 ORDER BY cl.class_name ASC");
mysqli_stmt_bind_param($stmt_c, "i", $id);
mysqli_stmt_execute($stmt_c);
$res_c = mysqli_stmt_get_result($stmt_c);
while ($r = mysqli_fetch_assoc($res_c)) {
    $classes[] = $r;
}
mysqli_stmt_close($stmt_c);

// Fetch salary payment history
$salaries = [];
$stmt_s = mysqli_prepare($conn, "SELECT * FROM teacher_salaries WHERE teacher_id = ? ORDER BY salary_year DESC, salary_month DESC");
mysqli_stmt_bind_param($stmt_s, "i", $id);
mysqli_stmt_execute($stmt_s);
$res_s = mysqli_stmt_get_result($stmt_s);
while ($s = mysqli_fetch_assoc($res_s)) {
    $salaries[] = $s;
}
mysqli_stmt_close($stmt_s);

$months = [1=>'January','February','March','April','May','June','July','August','September','October','November','December'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 print-hide">
    <div>
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to Teachers Directory</a>
        <h2 class="h3 mb-0">Teacher Profile: <?= e($tch['full_name']) ?> (<?= e($tch['teacher_id']) ?>)</h2>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print();" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print Profile</button>
        <?php if (has_permission('teachers_edit')): ?>
            <a href="edit.php?id=<?= $tch['id'] ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit Profile</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Sidebar Overview -->
    <div class="col-lg-4">
        <div class="card shadow-sm mb-4 text-center p-4">
            <div class="mb-3">
                <?php if (!empty($tch['photo']) && file_exists(__DIR__ . '/../../' . $tch['photo'])): ?>
                    <img src="<?= APP_URL . '/' . e($tch['photo']) ?>" alt="Photo" class="rounded-circle border p-1 shadow-sm" width="120" height="120" style="object-fit: cover;">
                <?php else: ?>
                    <img src="<?= APP_URL ?>/images/placeholder.svg" alt="Placeholder" class="rounded-circle border p-1" width="120" height="120">
                <?php endif; ?>
            </div>
            <h4 class="fw-bold mb-1 text-dark"><?= e($tch['full_name']) ?></h4>
            <span class="badge bg-primary fs-6 px-3 py-1 mb-2"><?= e($tch['teacher_id']) ?></span>
            <div>
                <?php if ($tch['status'] === 'active'): ?>
                    <span class="badge bg-success">Active Faculty Member</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Inactive</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold"><i class="bi bi-person-lines-fill me-1"></i>Personal & Professional Profile</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted"><?= __('father_name') ?></span>
                    <span class="fw-semibold text-dark"><?= e($tch['father_name']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted"><?= __('gender') ?></span>
                    <span class="fw-semibold text-dark text-capitalize"><?= e($tch['gender']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted"><?= __('phone') ?></span>
                    <span class="fw-bold text-primary"><?= e($tch['phone']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Qualification</span>
                    <span class="fw-semibold text-dark"><?= e($tch['qualification']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Specialization</span>
                    <span class="badge bg-light text-dark border"><?= e($tch['specialization']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Base Monthly Salary</span>
                    <span class="fw-bold text-success"><?= format_money($tch['salary']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Joining Date</span>
                    <span class="fw-semibold"><?= format_date($tch['joining_date']) ?></span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Right Side Details -->
    <div class="col-lg-8">
        <!-- Assigned Classes Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white py-3 fw-bold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-door-open me-1 text-primary"></i>Assigned Teaching Classes</span>
                <span class="badge bg-secondary"><?= count($classes) ?> Classes</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">Class Group</th>
                                <th>Course & Dept</th>
                                <th>Room</th>
                                <th>Schedule Days & Time</th>
                                <th>Enrolled</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($classes)): ?>
                                <?php foreach ($classes as $cl): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-dark"><?= e($cl['class_name']) ?></td>
                                        <td>
                                            <span class="fw-bold text-primary d-block"><?= e($cl['course_name']) ?></span>
                                            <small class="text-muted"><?= e($cl['department_name']) ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= e($cl['room']) ?></span></td>
                                        <td>
                                            <span class="d-block fw-semibold"><?= e($cl['days']) ?></span>
                                            <small class="text-muted"><?= e($cl['time']) ?></small>
                                        </td>
                                        <td><span class="badge bg-success-subtle text-success border border-success-subtle"><?= $cl['enrolled_students'] ?> Students</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No classes currently assigned to this teacher.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Salary History Card -->
        <?php if (has_permission('salary_view')): ?>
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 fw-bold"><i class="bi bi-cash-stack me-1 text-success"></i>Monthly Payroll & Salary Ledger</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th class="ps-4">Period</th>
                                    <th>Gross Amount</th>
                                    <th>Paid Amount</th>
                                    <th>Remaining</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($salaries)): ?>
                                    <?php foreach ($salaries as $s): ?>
                                        <tr>
                                            <td class="ps-4 fw-bold text-dark"><?= $months[$s['salary_month']] ?> <?= $s['salary_year'] ?></td>
                                            <td class="fw-semibold"><?= format_money($s['amount']) ?></td>
                                            <td class="fw-bold text-success"><?= format_money($s['paid_amount']) ?></td>
                                            <td class="fw-bold text-danger"><?= format_money($s['remaining']) ?></td>
                                            <td>
                                                <?php if ($s['status'] === 'paid'): ?>
                                                    <span class="badge bg-success">Paid</span>
                                                <?php elseif ($s['status'] === 'partial'): ?>
                                                    <span class="badge bg-warning text-dark">Partial</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Unpaid</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4 text-muted">No salary stubs recorded for this teacher yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
