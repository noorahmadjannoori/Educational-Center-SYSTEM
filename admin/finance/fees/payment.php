<?php
/**
 * Educational Center Management System
 * Record Student Fee Payment & Update Financial Ledger
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/lang.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_login();
require_permission('fees_add');

$enrollment_id = (int)($_GET['id'] ?? $_POST['enrollment_id'] ?? 0);

// Fetch enrollment details
$stmt = mysqli_prepare($conn, "SELECT e.*, s.student_id, s.full_name AS student_name,
                                      c.class_name, co.name AS course_name, d.name AS department_name
                               FROM enrollments e
                               JOIN students s ON e.student_id = s.id
                               JOIN classes c ON e.class_id = c.id
                               JOIN courses co ON c.course_id = co.id
                               JOIN departments d ON co.department_id = d.id
                               WHERE e.id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $enrollment_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$enrollment = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$enrollment) {
    redirect(APP_URL . '/404.php');
}

// Calculate current total paid and remaining balance
$stmt_p = mysqli_prepare($conn, "SELECT COALESCE(SUM(amount), 0) AS total_paid FROM fee_payments WHERE enrollment_id = ? AND status = 'active'");
mysqli_stmt_bind_param($stmt_p, "i", $enrollment_id);
mysqli_stmt_execute($stmt_p);
$res_p = mysqli_stmt_get_result($stmt_p);
$row_p = mysqli_fetch_assoc($res_p);
$total_paid = (float)$row_p['total_paid'];
mysqli_stmt_close($stmt_p);

$net_fee = (float)$enrollment['net_fee'];
$remaining = max(0.00, $net_fee - $total_paid);

$errors = [];
$payment_amount = $remaining;
$payment_date = date('Y-m-d');
$payment_method = 'cash';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = __('csrf_token_invalid');
    } else {
        $payment_amount = (float)($_POST['amount'] ?? 0);
        $payment_date = trim($_POST['payment_date'] ?? date('Y-m-d'));
        $payment_method = trim($_POST['payment_method'] ?? 'cash');
        $notes = trim($_POST['notes'] ?? '');

        if ($payment_amount <= 0) {
            $errors[] = "Payment amount must be greater than zero.";
        } elseif ($payment_amount > $remaining) {
            $errors[] = "Payment amount cannot exceed the remaining due balance (" . format_money($remaining) . "). Overpayment is not allowed.";
        }

        if (empty($payment_date)) {
            $errors[] = "Payment date is required.";
        }

        if (empty($errors)) {
            mysqli_begin_transaction($conn);

            try {
                // Generate unique receipt number e.g., REC-000001
                $receipt_number = generate_receipt_number($conn, 'REC-');
                $user_id = current_user_id();

                // 1. Insert fee_payments record
                $stmt_inst = mysqli_prepare($conn, "INSERT INTO fee_payments (enrollment_id, receipt_number, payment_date, amount, payment_method, notes, received_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'active')");
                mysqli_stmt_bind_param($stmt_inst, "issdssi", $enrollment_id, $receipt_number, $payment_date, $payment_amount, $payment_method, $notes, $user_id);
                mysqli_stmt_execute($stmt_inst);
                $payment_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt_inst);

                // 2. Insert financial_transactions record for cashbook & profit/loss tracking
                $description = "Student Fee Payment: " . $enrollment['student_id'] . " - " . $enrollment['student_name'] . " (" . $enrollment['course_name'] . ")";
                $stmt_ft = mysqli_prepare($conn, "INSERT INTO financial_transactions (transaction_date, transaction_type, reference_type, reference_id, description, income, expense, created_by) VALUES (?, 'income', 'fee_payment', ?, ?, ?, 0.00, ?)");
                mysqli_stmt_bind_param($stmt_ft, "sidsi", $payment_date, $payment_id, $description, $payment_amount, $user_id);
                mysqli_stmt_execute($stmt_ft);
                mysqli_stmt_close($stmt_ft);

                mysqli_commit($conn);

                log_audit('fee_payment_recorded', 'fees', $payment_id, "Recorded payment of " . format_money($payment_amount) . " for student " . $enrollment['student_id'] . " (Receipt: " . $receipt_number . ")");
                set_flash('success', "Payment recorded successfully! Receipt #" . $receipt_number . " generated.");
                redirect('view.php?id=' . $enrollment_id);
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $errors[] = "Failed to record fee payment: " . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-bold"><i class="bi bi-cash-stack me-2 text-success"></i>Record Student Fee Payment</h2>
                    <a href="view.php?id=<?= $enrollment_id ?>" class="btn btn-sm btn-outline-secondary">Back to Fee Account</a>
                </div>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="alert alert-light border mb-4">
                    <div class="row text-center">
                        <div class="col-4 border-end">
                            <span class="text-muted small d-block">Net Course Fee</span>
                            <span class="fw-bold text-dark"><?= format_money($net_fee) ?></span>
                        </div>
                        <div class="col-4 border-end">
                            <span class="text-muted small d-block">Total Paid</span>
                            <span class="fw-bold text-success"><?= format_money($total_paid) ?></span>
                        </div>
                        <div class="col-4">
                            <span class="text-muted small d-block">Remaining Due</span>
                            <span class="fw-bold text-danger fs-6"><?= format_money($remaining) ?></span>
                        </div>
                    </div>
                </div>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <input type="hidden" name="enrollment_id" value="<?= $enrollment_id ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Student & Course</label>
                        <input type="text" class="form-value form-control bg-light" value="<?= e($enrollment['student_id'] . ' - ' . $enrollment['student_name'] . ' (' . $enrollment['course_name'] . ')') ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label for="amount" class="form-label fw-semibold">Payment Amount (AFN) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" max="<?= $remaining ?>" class="form-control form-control-lg fw-bold text-success" id="amount" name="amount" value="<?= e($payment_amount) ?>" required>
                        <div class="form-text">Maximum payable amount is <?= format_money($remaining) ?>.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="payment_date" class="form-label fw-semibold">Payment Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="payment_date" name="payment_date" value="<?= e($payment_date) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="payment_method" class="form-label fw-semibold">Payment Method <span class="text-danger">*</span></label>
                            <select class="form-select" id="payment_method" name="payment_method" required>
                                <option value="cash" <?= $payment_method === 'cash' ? 'selected' : '' ?>>Cash</option>
                                <option value="bank" <?= $payment_method === 'bank' ? 'selected' : '' ?>>Bank Transfer</option>
                                <option value="other" <?= $payment_method === 'other' ? 'selected' : '' ?>>Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label fw-semibold">Payment Remarks / Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="Optional installment notes..."><?= e($notes) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="view.php?id=<?= $enrollment_id ?>" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i>Confirm & Print Receipt</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
