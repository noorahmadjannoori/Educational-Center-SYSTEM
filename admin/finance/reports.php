<?php
/**
 * Educational Center Management System
 * Consolidated Financial Reports (Daily, Monthly, Outstanding lists)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('fees_view'); // Requires basic finance viewing permissions

$report_type = $_GET['type'] ?? 'daily'; // daily, monthly, outstanding_fees, outstanding_salaries
$selected_date = $_GET['date'] ?? date('Y-m-d');
$selected_month = (int)($_GET['month'] ?? date('n'));
$selected_year = (int)($_GET['year'] ?? date('Y'));

$months = [1=>'January','February','March','April','May','June','July','August','September','October','November','December'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center print-hide">
    <h2 class="h3 mb-0">Financial Reports Dashboard</h2>
    <button onclick="window.print()" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i>Print Report</button>
</div>

<!-- Print Only Header -->
<div class="print-only text-center mb-4">
    <h1 class="h2 fw-bold mb-1">Educational Center Management System</h1>
    <h3 class="h4 text-muted mb-2">Official Financial Report - <?= ucfirst(str_replace('_', ' ', $report_type)) ?></h3>
    <hr>
</div>

<!-- Tabs for Report Categories -->
<ul class="nav nav-tabs mb-4 print-hide">
    <li class="nav-item">
        <a class="nav-link <?= $report_type === 'daily' ? 'active fw-bold' : '' ?>" href="?type=daily&date=<?= e($selected_date) ?>">Daily Ledger Summary</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $report_type === 'monthly' ? 'active fw-bold' : '' ?>" href="?type=monthly&month=<?= $selected_month ?>&year=<?= $selected_year ?>">Monthly Summary Reports</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $report_type === 'outstanding_fees' ? 'active fw-bold' : '' ?>" href="?type=outstanding_fees">Outstanding Student Fees</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $report_type === 'outstanding_salaries' ? 'active fw-bold' : '' ?>" href="?type=outstanding_salaries">Outstanding Salaries Payroll</a>
    </li>
</ul>

<!-- Filter Box -->
<div class="card mb-4 print-hide">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="type" value="<?= e($report_type) ?>">

            <?php if ($report_type === 'daily'): ?>
                <div class="col-md-9">
                    <label class="form-label small">Select Date</label>
                    <input type="date" name="date" class="form-input" value="<?= e($selected_date) ?>" required>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-primary w-100">Load Report</button>
                </div>
            <?php elseif ($report_type === 'monthly'): ?>
                <div class="col-md-5">
                    <label class="form-label small">Month</label>
                    <select name="month" class="form-select" required>
                        <?php foreach ($months as $num => $name): ?>
                            <option value="<?= $num ?>" <?= $selected_month === $num ? 'selected' : '' ?>><?= $name ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small">Year</label>
                    <select name="year" class="form-select" required>
                        <?php for ($y = date('Y') + 1; $y >= 2024; $y--): ?>
                            <option value="<?= $y ?>" <?= $selected_year === $y ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Load Report</button>
                </div>
            <?php else: ?>
                <div class="col-12 text-muted small">
                    <i class="bi bi-info-circle me-1"></i>Outstanding reports query all current unpaid and partial records across the entire database. No date filters are required.
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Report Views -->
<?php if ($report_type === 'daily'): ?>
    <!-- Daily Report -->
    <?php
    $daily_tx = [];
    $tot_in = 0.00;
    $tot_out = 0.00;
    $stmt = mysqli_prepare($conn, "SELECT * FROM `financial_transactions` WHERE `transaction_date` = ? ORDER BY `id` ASC");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $selected_date);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $daily_tx[] = $row;
            $tot_in += (float)$row['income'];
            $tot_out += (float)$row['expense'];
        }
        mysqli_stmt_close($stmt);
    }
    ?>
    <div class="card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark"><i class="bi bi-calendar3 me-1 text-primary"></i>Ledger Entries for: <?= format_date($selected_date) ?></span>
            <div>
                <span class="badge bg-success me-2">Income: +<?= format_money($tot_in) ?></span>
                <span class="badge bg-danger">Expenses: -<?= format_money($tot_out) ?></span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 15%">Reference Type</th>
                            <th style="width: 55%">Description</th>
                            <th style="width: 15%" class="text-end">Income</th>
                            <th style="width: 15%" class="text-end">Expense</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($daily_tx)): ?>
                            <?php foreach ($daily_tx as $tx): ?>
                                <tr>
                                    <td><span class="badge text-capitalize text-dark bg-light border"><?= str_replace('_', ' ', $tx['reference_type']) ?></span></td>
                                    <td class="small text-muted text-wrap"><?= e($tx['description']) ?></td>
                                    <td class="text-end text-success fw-bold"><?= (float)$tx['income'] > 0 ? '+' . format_money($tx['income']) : '-' ?></td>
                                    <td class="text-end text-danger fw-bold"><?= (float)$tx['expense'] > 0 ? '-' . format_money($tx['expense']) : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">No financial transactions recorded on this date.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'monthly'): ?>
    <!-- Monthly Report -->
    <?php
    $monthly_tx = [];
    $tot_in = 0.00;
    $tot_out = 0.00;
    $stmt = mysqli_prepare($conn, "SELECT reference_type, SUM(income) AS total_income, SUM(expense) AS total_expense
                                   FROM `financial_transactions`
                                   WHERE MONTH(`transaction_date`) = ? AND YEAR(`transaction_date`) = ?
                                   GROUP BY reference_type");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ii", $selected_month, $selected_year);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $monthly_tx[] = $row;
            $tot_in += (float)$row['total_income'];
            $tot_out += (float)$row['total_expense'];
        }
        mysqli_stmt_close($stmt);
    }
    ?>
    <div class="card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark"><i class="bi bi-calendar-range-fill me-1 text-primary"></i>Period Summary: <?= $months[$selected_month] ?> <?= $selected_year ?></span>
            <div>
                <span class="badge bg-success me-2">Income: +<?= format_money($tot_in) ?></span>
                <span class="badge bg-danger">Expenses: -<?= format_money($tot_out) ?></span>
                <span class="badge bg-info text-dark">Net: <?= format_money($tot_in - $tot_out) ?></span>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 40%">Category Source</th>
                            <th style="width: 30%" class="text-end">Total Income</th>
                            <th style="width: 30%" class="text-end">Total Expense</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($monthly_tx)): ?>
                            <?php foreach ($monthly_tx as $tx): ?>
                                <tr>
                                    <td class="text-capitalize fw-bold"><?= str_replace('_', ' ', $tx['reference_type']) ?></td>
                                    <td class="text-end text-success fw-bold"><?= (float)$tx['total_income'] > 0 ? '+' . format_money($tx['total_income']) : '-' ?></td>
                                    <td class="text-end text-danger fw-bold"><?= (float)$tx['total_expense'] > 0 ? '-' . format_money($tx['total_expense']) : '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center py-5 text-muted">No monthly summary recorded for this period.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'outstanding_fees'): ?>
    <!-- Outstanding Student Fees -->
    <?php
    $out_fees = [];
    $total_outstanding_fees = 0.00;
    // Load student enrollments where net_fee > total_paid payments
    $res = mysqli_query($conn, "SELECT e.id, s.student_id AS std_id, s.full_name, co.name AS course_name, c.class_name, e.net_fee,
                                       COALESCE((SELECT SUM(fp.amount) FROM fee_payments fp WHERE fp.enrollment_id = e.id AND fp.status = 'active'), 0.00) AS total_paid
                                FROM enrollments e
                                JOIN students s ON e.student_id = s.id
                                JOIN classes c ON e.class_id = c.id
                                JOIN courses co ON c.course_id = co.id
                                WHERE e.status = 'active'");
    while ($row = mysqli_fetch_assoc($res)) {
        $net = (float)$row['net_fee'];
        $paid = (float)$row['total_paid'];
        $row['remaining'] = max(0.00, $net - $paid);

        if ($row['remaining'] > 0) {
            $out_fees[] = $row;
            $total_outstanding_fees += $row['remaining'];
        }
    }
    ?>
    <div class="card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark"><i class="bi bi-wallet-fill me-1 text-danger"></i>Outstanding Student Fee Balances</span>
            <span class="badge bg-danger">Total Outstanding Receivable: <?= format_money($total_outstanding_fees) ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Class (Course)</th>
                            <th class="text-end">Net Fee</th>
                            <th class="text-end text-success">Total Paid</th>
                            <th class="text-end text-danger fw-bold">Outstanding Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($out_fees)): ?>
                            <?php foreach ($out_fees as $fee): ?>
                                <tr>
                                    <td class="text-primary fw-bold"><?= e($fee['std_id']) ?></td>
                                    <td class="fw-bold text-dark"><?= e($fee['full_name']) ?></td>
                                    <td><?= e($fee['class_name']) ?> (<?= e($fee['course_name']) ?>)</td>
                                    <td class="text-end"><?= format_money($fee['net_fee']) ?></td>
                                    <td class="text-end text-success"><?= format_money($fee['total_paid']) ?></td>
                                    <td class="text-end text-danger fw-bold"><?= format_money($fee['remaining']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">All active students are fully paid! No outstanding balances.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'outstanding_salaries'): ?>
    <!-- Outstanding Salaries -->
    <?php
    $out_salaries = [];
    $total_outstanding_salaries = 0.00;

    // 1. Teacher Outstanding salaries
    $res_tch = mysqli_query($conn, "SELECT ts.*, t.full_name, t.teacher_id AS t_id FROM teacher_salaries ts JOIN teachers t ON ts.teacher_id = t.id WHERE ts.status != 'paid'");
    while ($row = mysqli_fetch_assoc($res_tch)) {
        $row['staff_type'] = 'Teacher';
        $row['staff_id'] = $row['t_id'];
        $out_salaries[] = $row;
        $total_outstanding_salaries += (float)$row['remaining'];
    }

    // 2. Employee Outstanding salaries
    $res_emp = mysqli_query($conn, "SELECT es.*, e.full_name, e.employee_id AS e_id, e.position FROM employee_salaries es JOIN employees e ON es.employee_id = e.id WHERE es.status != 'paid'");
    while ($row = mysqli_fetch_assoc($res_emp)) {
        $row['staff_type'] = 'General Employee (' . $row['position'] . ')';
        $row['staff_id'] = $row['e_id'];
        $out_salaries[] = $row;
        $total_outstanding_salaries += (float)$row['remaining'];
    }
    ?>
    <div class="card">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <span class="fw-bold text-dark"><i class="bi bi-person-fill-dash me-1 text-danger"></i>Outstanding Salaries Due</span>
            <span class="badge bg-danger">Total Outstanding Liabilities: <?= format_money($total_outstanding_salaries) ?></span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Staff ID</th>
                            <th>Staff Name</th>
                            <th>Type</th>
                            <th>Period</th>
                            <th class="text-end">Gross Salary</th>
                            <th class="text-end text-success">Total Paid</th>
                            <th class="text-end text-danger fw-bold">Outstanding Liability</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($out_salaries)): ?>
                            <?php foreach ($out_salaries as $sal): ?>
                                <tr>
                                    <td class="text-primary fw-bold"><?= e($sal['staff_id']) ?></td>
                                    <td class="fw-bold text-dark"><?= e($sal['full_name']) ?></td>
                                    <td><span class="small text-muted"><?= e($sal['staff_type']) ?></span></td>
                                    <td><?= $months[$sal['salary_month']] ?> <?= e($sal['salary_year']) ?></td>
                                    <td class="text-end"><?= format_money($sal['amount']) ?></td>
                                    <td class="text-end text-success"><?= format_money($sal['paid_amount']) ?></td>
                                    <td class="text-end text-danger fw-bold"><?= format_money($sal['remaining']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">All active staff are fully paid! No outstanding liabilities.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
