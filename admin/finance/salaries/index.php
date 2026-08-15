<?php
/**
 * Educational Center Management System
 * Payroll Directory & Monthly Salary Management
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/lang.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_login();
require_permission('salary_view');

$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));

if ($month < 1 || $month > 12) {
    $month = (int)date('n');
}
if ($year < 2020 || $year > 2035) {
    $year = (int)date('Y');
}

$months = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April', 5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'];

// Generate monthly payroll stubs for teachers and employees if not already present
if (has_permission('salary_add')) {
    // 1. Teachers stubs
    $teachers_res = mysqli_query($conn, "SELECT id, salary FROM teachers WHERE status = 'active'");
    if ($teachers_res) {
        while ($t = mysqli_fetch_assoc($teachers_res)) {
            $t_id = $t['id'];
            $base_salary = (float)$t['salary'];
            $chk_stmt = mysqli_prepare($conn, "SELECT id FROM teacher_salaries WHERE teacher_id = ? AND salary_month = ? AND salary_year = ? LIMIT 1");
            mysqli_stmt_bind_param($chk_stmt, "iii", $t_id, $month, $year);
            mysqli_stmt_execute($chk_stmt);
            $chk_res = mysqli_stmt_get_result($chk_stmt);
            if (mysqli_num_rows($chk_res) === 0) {
                $ins_stmt = mysqli_prepare($conn, "INSERT INTO teacher_salaries (teacher_id, salary_month, salary_year, amount, paid_amount, remaining, status, created_by) VALUES (?, ?, ?, ?, 0.00, ?, 'unpaid', ?)");
                $uid = current_user_id();
                mysqli_stmt_bind_param($ins_stmt, "iiiddi", $t_id, $month, $year, $base_salary, $base_salary, $uid);
                mysqli_stmt_execute($ins_stmt);
                mysqli_stmt_close($ins_stmt);
            }
            mysqli_stmt_close($chk_stmt);
        }
    }

    // 2. Employees stubs
    $employees_res = mysqli_query($conn, "SELECT id, salary FROM employees WHERE status = 'active'");
    if ($employees_res) {
        while ($e = mysqli_fetch_assoc($employees_res)) {
            $e_id = $e['id'];
            $base_salary = (float)$e['salary'];
            $chk_stmt = mysqli_prepare($conn, "SELECT id FROM employee_salaries WHERE employee_id = ? AND salary_month = ? AND salary_year = ? LIMIT 1");
            mysqli_stmt_bind_param($chk_stmt, "iii", $e_id, $month, $year);
            mysqli_stmt_execute($chk_stmt);
            $chk_res = mysqli_stmt_get_result($chk_stmt);
            if (mysqli_num_rows($chk_res) === 0) {
                $ins_stmt = mysqli_prepare($conn, "INSERT INTO employee_salaries (employee_id, salary_month, salary_year, amount, paid_amount, remaining, status, created_by) VALUES (?, ?, ?, ?, 0.00, ?, 'unpaid', ?)");
                $uid = current_user_id();
                mysqli_stmt_bind_param($ins_stmt, "iiiddi", $e_id, $month, $year, $base_salary, $base_salary, $uid);
                mysqli_stmt_execute($ins_stmt);
                mysqli_stmt_close($ins_stmt);
            }
            mysqli_stmt_close($chk_stmt);
        }
    }
}

// Fetch Teacher Payroll list
$teacher_salaries = [];
$stmt_ts = mysqli_prepare($conn, "SELECT ts.*, t.teacher_id AS t_code, t.full_name, t.specialization
                                  FROM teacher_salaries ts
                                  JOIN teachers t ON ts.teacher_id = t.id
                                  WHERE ts.salary_month = ? AND ts.salary_year = ?
                                  ORDER BY t.full_name ASC");
mysqli_stmt_bind_param($stmt_ts, "ii", $month, $year);
mysqli_stmt_execute($stmt_ts);
$res_ts = mysqli_stmt_get_result($stmt_ts);
while ($r = mysqli_fetch_assoc($res_ts)) {
    $teacher_salaries[] = $r;
}
mysqli_stmt_close($stmt_ts);

// Fetch Employee Payroll list
$employee_salaries = [];
$stmt_es = mysqli_prepare($conn, "SELECT es.*, e.employee_id AS e_code, e.full_name, e.position
                                  FROM employee_salaries es
                                  JOIN employees e ON es.employee_id = e.id
                                  WHERE es.salary_month = ? AND es.salary_year = ?
                                  ORDER BY e.full_name ASC");
mysqli_stmt_bind_param($stmt_es, "ii", $month, $year);
mysqli_stmt_execute($stmt_es);
$res_es = mysqli_stmt_get_result($stmt_es);
while ($r = mysqli_fetch_assoc($res_es)) {
    $employee_salaries[] = $r;
}
mysqli_stmt_close($stmt_es);

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 print-hide">
    <div>
        <h2 class="h3 mb-0">Payroll & Salary Ledger Management</h2>
        <span class="text-muted small">Manage monthly salaries for teaching faculty and staff employees</span>
    </div>
    <div>
        <button onclick="window.print();" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print Payroll</button>
    </div>
</div>

<!-- Month & Year Filter Form -->
<div class="card mb-4 shadow-sm print-hide">
    <div class="card-body">
        <form method="GET" action="" class="row g-3 align-items-center">
            <div class="col-md-4">
                <label for="month" class="form-label fw-semibold mb-1">Salary Month</label>
                <select name="month" id="month" class="form-select">
                    <?php foreach ($months as $num => $name): ?>
                        <option value="<?= $num ?>" <?= $num === $month ? 'selected' : '' ?>><?= $name ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label for="year" class="form-label fw-semibold mb-1">Salary Year</label>
                <select name="year" id="year" class="form-select">
                    <?php for ($y = date('Y'); $y >= 2024; $y--): ?>
                        <option value="<?= $y ?>" <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-md-4 mt-4">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Load Period Payroll</button>
            </div>
        </form>
    </div>
</div>

<div class="text-center mb-4 print-only d-none">
    <h3><?= e(APP_NAME) ?></h3>
    <h4>Monthly Payroll Sheet: <?= $months[$month] ?> <?= $year ?></h4>
</div>

<!-- Teacher Salaries Table -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 fw-bold text-dark d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-video3 me-2 text-primary"></i>Teaching Faculty Payroll (<?= $months[$month] ?> <?= $year ?>)</span>
        <span class="badge bg-primary"><?= count($teacher_salaries) ?> Faculty Members</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-4">Code</th>
                        <th>Teacher Name</th>
                        <th>Specialization</th>
                        <th>Gross Salary</th>
                        <th>Paid Amount</th>
                        <th>Remaining Due</th>
                        <th>Status</th>
                        <th class="pe-4 text-end print-hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($teacher_salaries)): ?>
                        <?php foreach ($teacher_salaries as $ts): ?>
                            <?php
                            $rem = (float)$ts['remaining'];
                            $paid = (float)$ts['paid_amount'];
                            $amt = (float)$ts['amount'];
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?= e($ts['t_code']) ?></td>
                                <td class="fw-bold text-dark"><?= e($ts['full_name']) ?></td>
                                <td class="text-muted"><?= e($ts['specialization']) ?></td>
                                <td class="fw-semibold"><?= format_money($amt) ?></td>
                                <td class="fw-bold text-success"><?= format_money($paid) ?></td>
                                <td class="fw-bold text-danger"><?= format_money($rem) ?></td>
                                <td>
                                    <?php if ($ts['status'] === 'paid'): ?>
                                        <span class="badge bg-success"><?= __('paid') ?></span>
                                    <?php elseif ($ts['status'] === 'partial'): ?>
                                        <span class="badge bg-warning text-dark"><?= __('partial') ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?= __('unpaid') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end print-hide">
                                    <?php if (has_permission('salary_payment') && $rem > 0): ?>
                                        <a href="pay_teacher.php?id=<?= $ts['id'] ?>" class="btn btn-sm btn-success"><i class="bi bi-cash-stack me-1"></i>Pay Salary</a>
                                    <?php else: ?>
                                        <span class="text-muted small">Fully Settled</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No teaching faculty salary stubs recorded for <?= $months[$month] ?> <?= $year ?>.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Employee Salaries Table -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 fw-bold text-dark d-flex justify-content-between align-items-center">
        <span><i class="bi bi-person-badge me-2 text-info"></i>Staff Employee Payroll (<?= $months[$month] ?> <?= $year ?>)</span>
        <span class="badge bg-info text-dark"><?= count($employee_salaries) ?> Staff Members</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-4">Code</th>
                        <th>Employee Name</th>
                        <th>Position</th>
                        <th>Gross Salary</th>
                        <th>Paid Amount</th>
                        <th>Remaining Due</th>
                        <th>Status</th>
                        <th class="pe-4 text-end print-hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($employee_salaries)): ?>
                        <?php foreach ($employee_salaries as $es): ?>
                            <?php
                            $rem = (float)$es['remaining'];
                            $paid = (float)$es['paid_amount'];
                            $amt = (float)$es['amount'];
                            ?>
                            <tr>
                                <td class="ps-4 fw-bold text-info"><?= e($es['e_code']) ?></td>
                                <td class="fw-bold text-dark"><?= e($es['full_name']) ?></td>
                                <td class="text-muted"><?= e($es['position']) ?></td>
                                <td class="fw-semibold"><?= format_money($amt) ?></td>
                                <td class="fw-bold text-success"><?= format_money($paid) ?></td>
                                <td class="fw-bold text-danger"><?= format_money($rem) ?></td>
                                <td>
                                    <?php if ($es['status'] === 'paid'): ?>
                                        <span class="badge bg-success"><?= __('paid') ?></span>
                                    <?php elseif ($es['status'] === 'partial'): ?>
                                        <span class="badge bg-warning text-dark"><?= __('partial') ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?= __('unpaid') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end print-hide">
                                    <?php if (has_permission('salary_payment') && $rem > 0): ?>
                                        <a href="pay_employee.php?id=<?= $es['id'] ?>" class="btn btn-sm btn-success"><i class="bi bi-cash-stack me-1"></i>Pay Salary</a>
                                    <?php else: ?>
                                        <span class="text-muted small">Fully Settled</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">No staff employee salary stubs recorded for <?= $months[$month] ?> <?= $year ?>.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
