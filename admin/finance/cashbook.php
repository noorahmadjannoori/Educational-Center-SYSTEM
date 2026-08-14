<?php
/**
 * Educational Center Management System
 * Centralized Running Cash Book Ledger
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('cashbook_view');

$errors = [];
$success_msg = '';

// Check if an Opening Balance transaction exists in database
$has_opening_balance = false;
$res_chk = mysqli_query($conn, "SELECT COUNT(*) FROM `financial_transactions` WHERE `reference_type` = 'opening_balance'");
$row_chk = mysqli_fetch_row($res_chk);
if ($row_chk[0] > 0) {
    $has_opening_balance = true;
}

// Handle Opening Balance Initialization / Resetting
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_initialize_opening'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $opening_amount = (float)($_POST['opening_amount'] ?? 0);
    $opening_date = $_POST['opening_date'] ?? date('Y-m-d');

    if ($opening_amount < 0) {
        $errors[] = "Opening balance amount cannot be negative.";
    } elseif ($has_opening_balance) {
        $errors[] = "Opening balance has already been initialized.";
    } else {
        mysqli_begin_transaction($conn);
        try {
            $user_id = current_user_id();

            // Insert unique opening balance transaction
            $stmt = mysqli_prepare($conn, "INSERT INTO `financial_transactions` (transaction_date, transaction_type, reference_type, reference_id, description, income, expense, created_by) VALUES (?, 'income', 'opening_balance', 0, 'Central Cash Book Opening Balance', ?, 0.00, ?)");
            mysqli_stmt_bind_param($stmt, "sdi", $opening_date, $opening_amount, $user_id);
            mysqli_stmt_execute($stmt);
            $new_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            log_audit("opening_balance_initialized", "finance", $new_id, "Initialized running Cash Book opening balance of " . format_money($opening_amount));
            $success_msg = "Running cashbook opening balance initialized successfully.";
            $has_opening_balance = true;

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Failed to initialize opening balance: " . $e->getMessage();
        }
    }
}

// Filter variables
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build filter where clauses
$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($date_from !== '') {
    $where_clauses[] = "`transaction_date` >= ?";
    $params[] = $date_from;
    $types .= "s";
}
if ($date_to !== '') {
    $where_clauses[] = "`transaction_date` <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$where_str = implode(" AND ", $where_clauses);

// Fetch all ledger transactions chronologically
// Ordering strictly by transaction_date ASC, id ASC to compute the running cash balance deterministically
$ledger_query = "SELECT * FROM `financial_transactions` WHERE $where_str ORDER BY `transaction_date` ASC, `id` ASC";
$transactions = [];
$stmt = mysqli_prepare($conn, $ledger_query);
if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $transactions[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Compute cumulative running balance chronologically
$running_balance = 0.00;
for ($i = 0; $i < count($transactions); $i++) {
    $inc = (float)$transactions[$i]['income'];
    $exp = (float)$transactions[$i]['expense'];
    $running_balance = $running_balance + $inc - $exp;
    $transactions[$i]['running_balance'] = $running_balance;
}

// Reverse chronological display for better user reading in paginated lists
$display_transactions = array_reverse($transactions);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center print-hide">
    <h2 class="h3 mb-0">Cash Book Ledger</h2>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Ledger</button>
    </div>
</div>

<!-- Print Only Header -->
<div class="print-only text-center mb-4">
    <h1 class="h2 fw-bold mb-1">Educational Center Management System</h1>
    <h3 class="h4 text-muted mb-3">Official Running Cash Book Ledger</h3>
    <hr>
</div>

<?php if ($success_msg !== ''): ?>
    <div class="alert alert-success print-hide"><?= e($success_msg) ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger print-hide">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Setup Opening Balance Alert if not initialized yet -->
<?php if (!$has_opening_balance && has_permission('finance_add')): ?>
    <div class="card mb-4 border border-warning bg-warning-subtle print-hide">
        <div class="card-body">
            <h5 class="fw-bold text-warning-dark mb-2"><i class="bi bi-exclamation-triangle me-2"></i>Opening Cash Balance Required</h5>
            <p class="small text-muted mb-3">You have not initialized an opening balance for your Cash Book yet. Please enter the starting cash amount below to establish a consistent running cashbook ledger.</p>
            <form method="POST" class="row g-2 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                <input type="hidden" name="action_initialize_opening" value="1">

                <div class="col-sm-4">
                    <label class="form-label small">Starting Balance (AFN)</label>
                    <input type="number" step="0.01" min="0" name="opening_amount" class="form-input" placeholder="e.g. 10000" required>
                </div>
                <div class="col-sm-4">
                    <label class="form-label small">Effective Date</label>
                    <input type="date" name="opening_date" class="form-input" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="col-sm-4">
                    <button type="submit" class="btn btn-warning w-100">Initialize Balance</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Filters Form -->
<div class="card mb-4 print-hide">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label small">From Date</label>
                <input type="date" name="date_from" class="form-input" value="<?= e($date_from) ?>">
            </div>
            <div class="col-md-5">
                <label class="form-label small">To Date</label>
                <input type="date" name="date_to" class="form-input" value="<?= e($date_to) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Filter Ledger</button>
            </div>
        </form>
    </div>
</div>

<!-- Ledger Grid -->
<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark"><i class="bi bi-journal-check me-1"></i>Running Cash Ledger Entries</span>
        <span class="fw-bold text-success">Current Running Balance: <?= format_money($running_balance) ?></span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width: 12%">Date</th>
                        <th style="width: 15%">Reference Type</th>
                        <th style="width: 35%">Transaction Description</th>
                        <th style="width: 12%" class="text-end">Income</th>
                        <th style="width: 12%" class="text-end">Expense</th>
                        <th style="width: 14%" class="text-end bg-light fw-bold text-dark">Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($display_transactions)): ?>
                        <?php foreach ($display_transactions as $row): ?>
                            <tr>
                                <td class="fw-bold"><?= format_date($row['transaction_date']) ?></td>
                                <td>
                                    <span class="badge text-capitalize text-dark bg-light border">
                                        <?= str_replace('_', ' ', $row['reference_type']) ?>
                                    </span>
                                </td>
                                <td class="small text-muted text-wrap"><?= e($row['description']) ?></td>
                                <td class="text-end text-success fw-semibold">
                                    <?= (float)$row['income'] > 0 ? '+' . format_money($row['income']) : '-' ?>
                                </td>
                                <td class="text-end text-danger fw-semibold">
                                    <?= (float)$row['expense'] > 0 ? '-' . format_money($row['expense']) : '-' ?>
                                </td>
                                <td class="text-end bg-light fw-bold text-dark"><?= format_money($row['running_balance']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No cash book ledger records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
