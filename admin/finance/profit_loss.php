<?php
/**
 * Educational Center Management System
 * Profit & Loss Operational Statements
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('profit_loss_view');

// Filters
$date_from = $_GET['date_from'] ?? date('Y-m-01'); // Defaults to first day of current month
$date_to = $_GET['date_to'] ?? date('Y-m-t');     // Defaults to last day of current month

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

// Fetch operational transactions categorized by Reference Type
$query = "SELECT reference_type, SUM(income) AS total_income, SUM(expense) AS total_expense
          FROM `financial_transactions`
          WHERE $where_str
          GROUP BY reference_type";

$income_breakdown = [];
$expense_breakdown = [];

$total_income = 0.00;
$total_expense = 0.00;

$stmt = mysqli_prepare($conn, $query);
if ($stmt) {
    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $ref = $row['reference_type'];
        $inc_val = (float)$row['total_income'];
        $exp_val = (float)$row['total_expense'];

        if ($inc_val > 0) {
            $income_breakdown[$ref] = $inc_val;
            $total_income += $inc_val;
        }
        if ($exp_val > 0) {
            $expense_breakdown[$ref] = $exp_val;
            $total_expense += $exp_val;
        }
    }
    mysqli_stmt_close($stmt);
}

// Compute Net Profit or Loss
$net_profit_loss = $total_income - $total_expense;

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center print-hide">
    <h2 class="h3 mb-0">Profit & Loss Statement</h2>
    <button class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Statement</button>
</div>

<!-- Print Only Header -->
<div class="print-only text-center mb-4">
    <h1 class="h2 fw-bold mb-1">Educational Center Management System</h1>
    <h3 class="h4 text-muted mb-2">Operational Profit & Loss Statement</h3>
    <span class="small text-secondary">Period: <?= format_date($date_from) ?> to <?= format_date($date_to) ?></span>
    <hr>
</div>

<!-- Date Filter Form -->
<div class="card mb-4 print-hide">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label small">Statement Period From</label>
                <input type="date" name="date_from" class="form-input" value="<?= e($date_from) ?>">
            </div>
            <div class="col-md-5">
                <label class="form-label small">Statement Period To</label>
                <input type="date" name="date_to" class="form-input" value="<?= e($date_to) ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">Load Statement</button>
            </div>
        </form>
    </div>
</div>

<!-- Profit / Loss Statement -->
<div class="row">
    <!-- Breakdown Grid -->
    <div class="col-lg-8">
        <!-- Incomes Breakdown -->
        <div class="card mb-4 border border-success-subtle">
            <div class="card-header bg-success-subtle text-success fw-bold py-3"><i class="bi bi-graph-up me-2"></i>Operational Incomes</div>
            <div class="card-body p-0">
                <table class="table align-middle mb-0">
                    <tbody>
                        <tr>
                            <td class="ps-4 fw-bold">Student Tuition Fee Payments</td>
                            <td class="pe-4 text-end fw-semibold text-success">+<?= format_money($income_breakdown['student_fee_payment'] ?? 0.00) ?></td>
                        </tr>
                        <tr>
                            <td class="ps-4 fw-bold">Other Non-Fee Incomes</td>
                            <td class="pe-4 text-end fw-semibold text-success">+<?= format_money($income_breakdown['other_income'] ?? 0.00) ?></td>
                        </tr>
                        <?php if (isset($income_breakdown['opening_balance'])): ?>
                            <tr>
                                <td class="ps-4 text-muted small italic">Opening Balance (Excluded from operational profits)</td>
                                <td class="pe-4 text-end text-muted small italic">+<?= format_money($income_breakdown['opening_balance']) ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                    <tfoot class="border-top-2 bg-light">
                        <tr class="fw-bold">
                            <td class="ps-4 fs-6 text-dark">TOTAL GROSS INCOME</td>
                            <td class="pe-4 text-end fs-5 text-success"><?= format_money($total_income) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Expenses Breakdown -->
        <div class="card mb-4 border border-danger-subtle">
            <div class="card-header bg-danger-subtle text-danger fw-bold py-3"><i class="bi bi-graph-down me-2"></i>Operational Expenses</div>
            <div class="card-body p-0">
                <table class="table align-middle mb-0">
                    <tbody>
                        <tr>
                            <td class="ps-4 fw-bold">Teacher Salary Payments</td>
                            <td class="pe-4 text-end fw-semibold text-danger">-<?= format_money($expense_breakdown['teacher_salary_payment'] ?? 0.00) ?></td>
                        </tr>
                        <tr>
                            <td class="ps-4 fw-bold">General Employees Salary Payments</td>
                            <td class="pe-4 text-end fw-semibold text-danger">-<?= format_money($expense_breakdown['employee_salary_payment'] ?? 0.00) ?></td>
                        </tr>
                        <tr>
                            <td class="ps-4 fw-bold">General Operational Expenses</td>
                            <td class="pe-4 text-end fw-semibold text-danger">-<?= format_money($expense_breakdown['other_expense'] ?? 0.00) ?></td>
                        </tr>
                    </tbody>
                    <tfoot class="border-top-2 bg-light">
                        <tr class="fw-bold">
                            <td class="ps-4 fs-6 text-dark">TOTAL OPERATIONAL EXPENSES</td>
                            <td class="pe-4 text-end fs-5 text-danger"><?= format_money($total_expense) ?></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Summary Box -->
    <div class="col-lg-4">
        <div class="card border border-2 border-primary">
            <div class="card-header bg-primary text-white py-3 fw-bold text-center"><i class="bi bi-pie-chart-fill me-1"></i>Statement Summary</div>
            <div class="card-body text-center py-5">
                <span class="text-muted small d-block mb-2">STATEMENT NET BALANCES</span>
                <?php if ($net_profit_loss > 0): ?>
                    <h2 class="fw-bold text-success display-6 mb-3">+<?= format_money($net_profit_loss) ?></h2>
                    <span class="badge bg-success-subtle text-success px-4 py-2 fs-6 border border-success">NET OPERATIONAL PROFIT</span>
                <?php elseif ($net_profit_loss < 0): ?>
                    <h2 class="fw-bold text-danger display-6 mb-3">-<?= format_money(abs($net_profit_loss)) ?></h2>
                    <span class="badge bg-danger-subtle text-danger px-4 py-2 fs-6 border border-danger">NET OPERATIONAL LOSS</span>
                <?php else: ?>
                    <h2 class="fw-bold text-dark display-6 mb-3"><?= format_money(0.00) ?></h2>
                    <span class="badge bg-secondary px-4 py-2 fs-6">BREAK-EVEN STATS</span>
                <?php endif; ?>

                <div class="border-top mt-4 pt-4 text-start">
                    <div class="d-flex justify-content-between mb-2 small text-muted">
                        <span>Period Covered:</span>
                        <span class="fw-bold text-dark"><?= format_date($date_from) ?> to <?= format_date($date_to) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
