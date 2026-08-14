<?php
/**
 * Educational Center Management System
 * Record Employee Salary Payment
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/lang.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_login();
require_permission('salary_payment');

$salary_id = (int)($_GET['id'] ?? 0);

// Fetch Salary row
$salary_row = null;
$stmt = mysqli_prepare($conn, "SELECT es.*, e.full_name, e.employee_id AS e_id, e.position
                               FROM employee_salaries es
                               JOIN employees e ON es.employee_id = e.id
                               WHERE es.id = ? LIMIT 1");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $salary_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $salary_row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}

if (!$salary_row) {
    redirect(APP_URL . '/404.php');
}

$remaining = (float)$salary_row['remaining'];
if ($remaining <= 0) {
    set_flash("Employee salary for this period is already fully paid.", "warning");
    redirect("index.php");
}

$months = [1=>'January','February','March','April','May','June','July','August','September','October','November','December'];
$period_str = $months[$salary_row['salary_month']] . " " . $salary_row['salary_year'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $amount = (float)($_POST['amount'] ?? 0);
    $payment_date = $_POST['payment_date'] ?? date('Y-m-d');
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $remarks = trim($_POST['remarks'] ?? '');

    if ($amount <= 0) {
        $errors[] = "Payment amount must be greater than zero.";
    }
    if ($amount > $remaining) {
        $errors[] = "Payment amount cannot exceed the remaining balance (" . format_money($remaining) . ").";
    }
    if (empty($payment_date)) {
        $errors[] = "Payment date is required.";
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            $user_id = current_user_id();

            // Generate unique receipt (SAL-REC-000001 format)
            $receipt_number = generate_receipt_number($conn, 'SAL-REC-', 'employee_salary_payments');

            // 1. Insert into employee_salary_payments
            $pay_stmt = mysqli_prepare($conn, "INSERT INTO `employee_salary_payments` (employee_salary_id, employee_id, amount, payment_date, receipt_number, payment_method, remarks, paid_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($pay_stmt, "iidisssi", $salary_id, $salary_row['employee_id'], $amount, $payment_date, $receipt_number, $payment_method, $remarks, $user_id);
            mysqli_stmt_execute($pay_stmt);
            $payment_id = mysqli_insert_id($conn);
            mysqli_stmt_close($pay_stmt);

            // 2. Update employee_salaries balance and status
            $new_paid = (float)$salary_row['paid_amount'] + $amount;
            $new_remaining = (float)$salary_row['amount'] - $new_paid;
            $new_status = ($new_remaining <= 0) ? 'paid' : 'partial';

            $up_stmt = mysqli_prepare($conn, "UPDATE `employee_salaries` SET paid_amount = ?, remaining = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            mysqli_stmt_bind_param($up_stmt, "ddsi", $new_paid, $new_remaining, $new_status, $salary_id);
            mysqli_stmt_execute($up_stmt);
            mysqli_stmt_close($up_stmt);

            // 3. Register in Running Cash Book ledger (financial_transactions)
            $desc = "Employee Salary Payment: " . $salary_row['full_name'] . " (" . $salary_row['e_id'] . ") for " . $period_str . " - Receipt: " . $receipt_number;
            $ft_stmt = mysqli_prepare($conn, "INSERT INTO `financial_transactions` (transaction_date, transaction_type, reference_type, reference_id, description, income, expense, created_by) VALUES (?, 'expense', 'employee_salary_payment', ?, ?, 0.00, ?, ?)");
            mysqli_stmt_bind_param($ft_stmt, "sdisdi", $payment_date, $payment_id, $desc, $amount, $user_id);
            mysqli_stmt_execute($ft_stmt);
            mysqli_stmt_close($ft_stmt);

            mysqli_commit($conn);
            log_audit("salary_payment_recorded", "salary", $payment_id, "Paid Employee Salary $receipt_number of " . format_money($amount) . " to " . $salary_row['full_name']);
            set_flash("Employee salary payment recorded successfully under receipt $receipt_number.", 'success');
            redirect("index.php?month=" . $salary_row['salary_month'] . "&year=" . $salary_row['salary_year']);

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Database transaction failed: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php?month=<?= $salary_row['salary_month'] ?>&year=<?= $salary_row['salary_year'] ?>" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to Payroll</a>
    <h2 class="h3 mb-0">Record Employee Salary Payment</h2>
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

<div class="row">
    <!-- Summary Column -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-white fw-bold"><i class="bi bi-info-circle me-1"></i>Salary Period Context</div>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted small">Employee ID</span>
                    <span class="fw-bold text-primary"><?= e($salary_row['e_id']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted small">Full Name</span>
                    <span class="fw-semibold"><?= e($salary_row['full_name']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted small">Position</span>
                    <span class="fw-semibold text-success"><?= e($salary_row['position']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted small">Salary Period</span>
                    <span class="fw-semibold text-dark"><?= $period_str ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3 border-top-2">
                    <span class="text-muted small">Monthly Gross Salary</span>
                    <span class="fw-bold"><?= format_money($salary_row['amount']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3 text-success bg-light">
                    <span class="small fw-semibold">Already Paid</span>
                    <span class="fw-bold"><?= format_money($salary_row['paid_amount']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3 text-danger bg-danger-subtle">
                    <span class="fw-bold">Remaining Due</span>
                    <span class="fw-bold"><?= format_money($remaining) ?></span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Form Column -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-white fw-bold"><i class="bi bg-cash me-1"></i>Enter Payment Details</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Payment Amount (AFN) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0.01" max="<?= $remaining ?>" name="amount" class="form-input" placeholder="e.g. 4000" value="<?= e($_POST['amount'] ?? '') ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" name="payment_date" class="form-input" value="<?= e($_POST['payment_date'] ?? date('Y-m-d')) ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                            <select name="payment_method" class="form-select" required>
                                <option value="cash">Cash</option>
                                <option value="bank">Bank Transfer</option>
                                <option value="other">Other Method</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Remarks / Notes</label>
                            <textarea name="remarks" class="form-input" rows="3" placeholder="Add specific payment descriptions..."><?= e($_POST['remarks'] ?? '') ?></textarea>
                        </div>

                        <div class="col-12 text-end border-top pt-3">
                            <a href="index.php?month=<?= $salary_row['salary_month'] ?>&year=<?= $salary_row['salary_year'] ?>" class="btn btn-outline-secondary me-2">Cancel</a>
                            <button type="submit" class="btn btn-success px-4"><i class="bi bi-check-circle me-1"></i>Record Salary Payment</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
