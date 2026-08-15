<?php
/**
 * Educational Center Management System
 * View Detailed Student Fee Statement & Payment Receipts
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/lang.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_login();
require_permission('fees_view');

$enrollment_id = (int)($_GET['id'] ?? 0);

// Fetch Enrollment and Fee details
$stmt = mysqli_prepare($conn, "SELECT e.*, s.student_id, s.full_name AS student_name, s.father_name, s.phone,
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

// Fetch all payment receipts under this enrollment
$payments = [];
$total_paid = 0.00;
$stmt_p = mysqli_prepare($conn, "SELECT fp.*, u.username AS receiver_name
                                 FROM fee_payments fp
                                 LEFT JOIN users u ON fp.received_by = u.id
                                 WHERE fp.enrollment_id = ? AND fp.status = 'active'
                                 ORDER BY fp.payment_date ASC, fp.id ASC");
mysqli_stmt_bind_param($stmt_p, "i", $enrollment_id);
mysqli_stmt_execute($stmt_p);
$res_p = mysqli_stmt_get_result($stmt_p);
while ($row = mysqli_fetch_assoc($res_p)) {
    $payments[] = $row;
    $total_paid += (float)$row['amount'];
}
mysqli_stmt_close($stmt_p);

$net_fee = (float)$enrollment['net_fee'];
$remaining = max(0.00, $net_fee - $total_paid);

if ($total_paid <= 0) {
    $status_label = 'unpaid';
} elseif ($remaining <= 0) {
    $status_label = 'paid';
} else {
    $status_label = 'partial';
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 print-hide">
    <div>
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to Fees Directory</a>
        <h2 class="h3 mb-0">Fee Account Statement: <?= e($enrollment['student_name']) ?> (<?= e($enrollment['student_id']) ?>)</h2>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print();" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print Statement</button>
        <?php if (has_permission('fees_add') && $remaining > 0): ?>
            <a href="payment.php?id=<?= $enrollment_id ?>" class="btn btn-success"><i class="bi bi-cash-stack me-1"></i>Record Payment</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <!-- Fee Account Card Left -->
    <div class="col-lg-4">
        <div class="card mb-4 shadow-sm">
            <div class="card-header bg-white fw-bold"><i class="bi bi-info-circle me-1"></i>Student & Enrollment Information</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Student ID</span>
                    <span class="fw-bold text-primary"><?= e($enrollment['student_id']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Full Name</span>
                    <span class="fw-bold text-dark"><?= e($enrollment['student_name']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted"><?= __('father_name') ?></span>
                    <span class="fw-semibold"><?= e($enrollment['father_name']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Department</span>
                    <span class="fw-semibold text-dark"><?= e($enrollment['department_name']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Course Program</span>
                    <span class="fw-semibold text-dark"><?= e($enrollment['course_name']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Class Name</span>
                    <span class="fw-bold text-dark"><?= e($enrollment['class_name']) ?></span>
                </li>
            </ul>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold"><i class="bi bi-wallet2 me-1"></i>Financial Obligations Summary</div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Original Course Fee</span>
                    <span class="fw-bold"><?= format_money($enrollment['original_fee']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3 text-danger">
                    <span>Applied Discount</span>
                    <span class="fw-bold">-<?= format_money($enrollment['discount']) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3 bg-light border-top border-bottom">
                    <span class="fw-bold text-dark">Agreed Net Payable Fee</span>
                    <span class="fw-bold text-dark fs-6"><?= format_money($net_fee) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3 text-success">
                    <span class="fw-bold">Total Installments Paid</span>
                    <span class="fw-bold fs-6"><?= format_money($total_paid) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3 text-danger bg-danger-subtle">
                    <span class="fw-bold">Remaining Due Balance</span>
                    <span class="fw-bold fs-6"><?= format_money($remaining) ?></span>
                </li>
                <li class="list-group-item d-flex justify-content-between py-3">
                    <span class="text-muted">Payment Status</span>
                    <?php if ($status_label === 'paid'): ?>
                        <span class="badge bg-success"><?= __('paid') ?></span>
                    <?php elseif ($status_label === 'partial'): ?>
                        <span class="badge bg-warning"><?= __('partial') ?></span>
                    <?php else: ?>
                        <span class="badge bg-danger"><?= __('unpaid') ?></span>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </div>

    <!-- Payments Ledger Right -->
    <div class="col-lg-8">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white py-3 fw-bold text-dark d-flex justify-content-between align-items-center">
                <span><i class="bi bi-journal-check me-1"></i>Installments Payment Ledger & Receipts</span>
                <span class="badge bg-secondary"><?= count($payments) ?> Transactions</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th class="ps-4">Receipt #</th>
                                <th>Payment Date</th>
                                <th>Method</th>
                                <th>Amount Paid</th>
                                <th>Received By</th>
                                <th class="pe-4 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($payments)): ?>
                                <?php foreach ($payments as $pay): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary"><?= e($pay['receipt_number']) ?></td>
                                        <td class="fw-semibold"><?= format_date($pay['payment_date']) ?></td>
                                        <td><span class="badge bg-light text-dark border text-uppercase"><?= e($pay['payment_method']) ?></span></td>
                                        <td class="fw-bold text-success"><?= format_money($pay['amount']) ?></td>
                                        <td class="text-muted"><?= e($pay['receiver_name'] ?: 'System') ?></td>
                                        <td class="pe-4 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="printReceipt('<?= e($pay['receipt_number']) ?>', '<?= e($enrollment['student_id']) ?>', '<?= e($enrollment['student_name']) ?>', '<?= e($enrollment['course_name']) ?>', '<?= e($enrollment['class_name']) ?>', '<?= format_money($enrollment['original_fee']) ?>', '<?= format_money($enrollment['discount']) ?>', '<?= format_money($net_fee) ?>', '<?= format_money($pay['amount']) ?>', '<?= format_money($total_paid) ?>', '<?= format_money($remaining) ?>', '<?= format_date($pay['payment_date']) ?>', '<?= e($pay['receiver_name'] ?: 'System') ?>')">
                                                <i class="bi bi-receipt me-1"></i>Print Receipt
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">No fee payments recorded for this enrollment yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Receipt Modal -->
<div class="modal fade" id="receiptModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="receiptModalTitle">Official Fee Receipt</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="receiptPrintArea">
                <div class="text-center mb-3">
                    <h4 class="fw-bold mb-1"><?= e(APP_NAME) ?></h4>
                    <span class="text-muted small">Official Student Fee Payment Receipt</span>
                </div>
                <div class="border-top border-bottom py-2 mb-3 small">
                    <div class="d-flex justify-content-between">
                        <span>Receipt Number: <strong id="r_number" class="text-primary"></strong></span>
                        <span>Date: <strong id="r_date"></strong></span>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span>Student: <strong id="r_student"></strong></span>
                        <span>Student ID: <strong id="r_std_id"></strong></span>
                    </div>
                    <div class="d-flex justify-content-between mt-1">
                        <span>Class: <strong id="r_class"></strong></span>
                        <span>Course: <strong id="r_course"></strong></span>
                    </div>
                </div>

                <div class="small">
                    <div class="d-flex justify-content-between py-1">
                        <span class="text-muted">Original Fee:</span>
                        <span id="r_original"></span>
                    </div>
                    <div class="d-flex justify-content-between py-1 text-danger">
                        <span>Discount:</span>
                        <span id="r_discount"></span>
                    </div>
                    <div class="d-flex justify-content-between py-1 fw-bold border-top border-bottom">
                        <span>Net Payable Fee:</span>
                        <span id="r_net"></span>
                    </div>
                    <div class="d-flex justify-content-between py-2 text-success fw-bold fs-6">
                        <span>Current Payment Amount:</span>
                        <span id="r_amount"></span>
                    </div>
                    <div class="d-flex justify-content-between py-1 text-danger">
                        <span>Remaining Due Balance:</span>
                        <span id="r_remaining" class="fw-bold"></span>
                    </div>
                </div>

                <div class="border-top mt-4 pt-3 d-flex justify-content-between align-items-center small text-muted">
                    <span>Received By: <strong id="r_receiver" class="text-dark"></strong></span>
                    <span>Signature: ____________</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Receipt</button>
            </div>
        </div>
    </div>
</div>

<script>
function printReceipt(recNo, stdId, stdName, course, className, orig, disc, net, amount, totalPaid, rem, date, receiver) {
    document.getElementById('r_number').innerText = recNo;
    document.getElementById('r_std_id').innerText = stdId;
    document.getElementById('r_student').innerText = stdName;
    document.getElementById('r_course').innerText = course;
    document.getElementById('r_class').innerText = className;
    document.getElementById('r_original').innerText = orig;
    document.getElementById('r_discount').innerText = disc;
    document.getElementById('r_net').innerText = net;
    document.getElementById('r_amount').innerText = amount;
    document.getElementById('r_remaining').innerText = rem;
    document.getElementById('r_date').innerText = date;
    document.getElementById('r_receiver').innerText = receiver;

    var modal = new bootstrap.Modal(document.getElementById('receiptModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
