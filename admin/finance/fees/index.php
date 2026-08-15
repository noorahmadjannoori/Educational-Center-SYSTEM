<?php
/**
 * Educational Center Management System
 * Student Fees Accounts & Ledger Directory
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/lang.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_login();
require_permission('fees_view');

// Search & Filter parameters
$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');

$sql = "SELECT e.id AS enrollment_id, e.original_fee, e.discount, e.net_fee, e.status AS enroll_status,
               s.id AS student_db_id, s.student_id, s.full_name AS student_name,
               c.class_name, co.name AS course_name,
               COALESCE((SELECT SUM(fp.amount) FROM fee_payments fp WHERE fp.enrollment_id = e.id AND fp.status = 'active'), 0.00) AS total_paid
        FROM enrollments e
        JOIN students s ON e.student_id = s.id
        JOIN classes c ON e.class_id = c.id
        JOIN courses co ON c.course_id = co.id";

$where_clauses = [];
$params = [];
$types = '';

if ($search !== '') {
    $where_clauses[] = "(s.student_id LIKE ? OR s.full_name LIKE ? OR c.class_name LIKE ? OR co.name LIKE ?)";
    $like = "%$search%";
    $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
    $types .= 'ssss';
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY e.id DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt && !empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$fee_rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $paid = (float)$row['total_paid'];
    $net = (float)$row['net_fee'];
    $remaining = max(0.00, $net - $paid);

    if ($paid <= 0) {
        $p_status = 'unpaid';
    } elseif ($remaining <= 0) {
        $p_status = 'paid';
    } else {
        $p_status = 'partial';
    }

    $row['calculated_paid'] = $paid;
    $row['calculated_remaining'] = $remaining;
    $row['calculated_status'] = $p_status;

    // Filter by calculated payment status if requested
    if ($status_filter !== '' && $p_status !== $status_filter) {
        continue;
    }

    $fee_rows[] = $row;
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0"><?= __('student_fees') ?> Directory</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/index.php"><?= __('dashboard') ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= __('student_fees') ?></li>
            </ol>
        </nav>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-center">
            <div class="col-md-6">
                <label class="form-label small text-muted">Search Fee Account</label>
                <input type="text" name="search" class="form-control" placeholder="Student ID, Name, Class or Course..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Payment Status</label>
                <select name="status" class="form-select">
                    <option value="">-- All Payment Statuses --</option>
                    <option value="unpaid" <?= ($status_filter === 'unpaid') ? 'selected' : '' ?>><= __('unpaid') ?></option>
                    <option value="partial" <?= ($status_filter === 'partial') ? 'selected' : '' ?>><= __('partial') ?></option>
                    <option value="paid" <?= ($status_filter === 'paid') ? 'selected' : '' ?>><= __('paid') ?></option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100"><?= __('filter') ?></button>
                <?php if ($search !== '' || $status_filter !== ''): ?>
                    <a href="index.php" class="btn btn-outline-secondary w-100"><?= __('reset') ?></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-4">Student ID / Name</th>
                        <th>Class & Course</th>
                        <th>Original Fee</th>
                        <th>Discount</th>
                        <th>Net Fee</th>
                        <th>Total Paid</th>
                        <th>Remaining Due</th>
                        <th>Payment Status</th>
                        <th class="pe-4 text-end"><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($fee_rows)): ?>
                        <?php foreach ($fee_rows as $row): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?= e($row['student_name']) ?></div>
                                    <span class="text-primary fw-semibold small"><?= e($row['student_id']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($row['class_name']) ?></div>
                                    <span class="text-muted small"><?= e($row['course_name']) ?></span>
                                </td>
                                <td><?= format_money($row['original_fee']) ?></td>
                                <td class="text-danger">-<?= format_money($row['discount']) ?></td>
                                <td class="fw-bold text-dark"><?= format_money($row['net_fee']) ?></td>
                                <td class="fw-bold text-success"><?= format_money($row['calculated_paid']) ?></td>
                                <td class="fw-bold text-danger"><?= format_money($row['calculated_remaining']) ?></td>
                                <td>
                                    <?php if ($row['calculated_status'] === 'paid'): ?>
                                        <span class="badge bg-success"><?= __('paid') ?></span>
                                    <?php elseif ($row['calculated_status'] === 'partial'): ?>
                                        <span class="badge bg-warning"><?= __('partial') ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?= __('unpaid') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <a href="view.php?id=<?= $row['enrollment_id'] ?>" class="btn btn-sm btn-outline-info" title="View Statement"><i class="bi bi-eye"></i> Statement</a>
                                        <?php if (has_permission('fees_add') && $row['calculated_remaining'] > 0): ?>
                                            <a href="payment.php?id=<?= $row['enrollment_id'] ?>" class="btn btn-sm btn-success" title="Record Payment"><i class="bi bi-cash-stack"></i> Pay</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted"><?= __('no_records') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
