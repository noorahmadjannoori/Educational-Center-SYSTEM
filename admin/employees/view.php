<?php
/**
 * Educational Center Management System
 * View Non-Teaching Staff Employee Profile & Salary History
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('employees_view');

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM employees WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$emp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$emp) {
    redirect(APP_URL . '/404.php');
}

// Fetch employee salary history
$salaries = [];
$stmt_s = mysqli_prepare($conn, "SELECT * FROM employee_salaries WHERE employee_id = ? ORDER BY salary_year DESC, salary_month DESC");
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
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to Employees Directory</a>
        <h2 class="h3 mb-0">Employee Profile: <?= e($emp['full_name']) ?> (<?= e($emp['employee_id']) ?>)</h2>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print();" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print Profile</button>
        <?php if (has_permission('employees_edit')): ?>
            <a href="edit.php?id=<?= $emp['id'] ?>" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit Profile</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Sidebar Overview -->
    <div class="col-lg-4">
        <div class="card shadow-sm mb-4 text-center p-4">
            <div class="mb-3">
                <?php if (!empty($emp['photo']) && file_exists(__DIR__ . '/../../' . $emp['photo'])): ?>
                    <img src="<?= APP_URL . '/' . e($emp['photo']) ?>" alt="Photo" class="rounded-circle border p-1 shadow-sm" width="120" height="120" style="object-fit: cover;">
                <?php else: ?>
                    <img src="<?= APP_URL ?>/images/placeholder.svg" alt="Placeholder" class="rounded-circle border p-1" width="120" height="120">
                <?php endif; ?>
            </div>
            <h4 class="fw-bold mb-1 text-dark"><?= e($emp['full_name']) ?></h4>
            <span class="badge bg-info fs-6 px-3 py-1 mb-2 text-dark"><?= e($emp['employee_id']) ?></span>
            <div>
                <?php if ($emp['status'] === 'active'): ?>
                    <span class="badge bg-success">Active Staff Member</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Inactive</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold"><i class="bi bi-person-lines-fill me-1"></i>Personal & Job Details</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted"><?= __('father_name') ?></span>
                    <span class="fw-semibold text-dark"><?= e($emp['father_name']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted"><?= __('gender') ?></span>
                    <span class="fw-semibold text-dark text-capitalize"><?= e($emp['gender']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted"><?= __('phone') ?></span>
                    <span class="fw-bold text-primary"><?= e($emp['phone']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Job Position / Title</span>
                    <span class="badge bg-light text-dark border"><?= e($emp['position']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Base Monthly Salary</span>
                    <span class="fw-bold text-success"><?= format_money($emp['salary']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Joining Date</span>
                    <span class="fw-semibold"><?= format_date($emp['joining_date']) ?></span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Right Side Salary Ledger -->
    <div class="col-lg-8">
        <?php if (has_permission('salary_view')): ?>
            <div class="card shadow-sm">
                <div class="card-header bg-white py-3 fw-bold"><i class="bi bi-cash-stack me-1 text-success"></i>Monthly Payroll & Salary History</div>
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
                                        <td colspan="5" class="text-center py-4 text-muted">No salary stubs recorded for this employee yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info">Salary history details are restricted based on your system role permissions.</div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
