<?php
/**
 * Educational Center Management System
 * Record General Expense Transaction
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/lang.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_login();
require_permission('expenses_add');

$errors = [];

// Fetch active categories
$categories = [];
$res_cat = mysqli_query($conn, "SELECT id, name FROM expense_categories WHERE status = 'active' ORDER BY name ASC");
while ($row = mysqli_fetch_assoc($res_cat)) {
    $categories[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $category_id = (int)($_POST['category_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $expense_date = $_POST['expense_date'] ?? date('Y-m-d');
    $paid_to = trim($_POST['paid_to'] ?? '');
    $reference_number = trim($_POST['reference_number'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($category_id <= 0) {
        $errors[] = "Please select a valid active expense category.";
    }
    if ($amount <= 0) {
        $errors[] = "Amount must be greater than zero.";
    }
    if (empty($expense_date)) {
        $errors[] = "Expense transaction date is required.";
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            $user_id = current_user_id();

            // 1. Insert into expenses
            $stmt = mysqli_prepare($conn, "INSERT INTO `expenses` (category_id, amount, expense_date, description, paid_to, reference_number, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "idssssi", $category_id, $amount, $expense_date, $description, $paid_to, $reference_number, $user_id);
            mysqli_stmt_execute($stmt);
            $expense_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            // Fetch category name for transaction ledger description
            $cat_name = '';
            foreach ($categories as $cat) {
                if ($cat['id'] === $category_id) {
                    $cat_name = $cat['name'];
                    break;
                }
            }

            // 2. Insert into Running Cash Book ledger (financial_transactions)
            $desc = "General Expense: [" . $cat_name . "] - Paid To: " . ($paid_to ?: 'N/A') . " (Ref: " . ($reference_number ?: '-') . ") - " . $description;
            $ft_stmt = mysqli_prepare($conn, "INSERT INTO `financial_transactions` (transaction_date, transaction_type, reference_type, reference_id, description, income, expense, created_by) VALUES (?, 'expense', 'other_expense', ?, ?, 0.00, ?, ?)");
            mysqli_stmt_bind_param($ft_stmt, "sdisdi", $expense_date, $expense_id, $desc, $amount, $user_id);
            mysqli_stmt_execute($ft_stmt);
            mysqli_stmt_close($ft_stmt);

            mysqli_commit($conn);
            log_audit("expense_recorded", "finance", $expense_id, "Recorded general expense ID $expense_id of " . format_money($amount) . " under category $cat_name");
            set_flash("Expense recorded successfully.", 'success');
            redirect("index.php");

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Database transaction failed: " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to Expenses</a>
    <h2 class="h3 mb-0">Record General Expense</h2>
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

<div class="card">
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Expense Category <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <option value="">-- Choose Category --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= isset($_POST['category_id']) && (int)$_POST['category_id'] === $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Amount (AFN) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" class="form-input" placeholder="e.g. 800" value="<?= e($_POST['amount'] ?? '') ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Date <span class="text-danger">*</span></label>
                    <input type="date" name="expense_date" class="form-input" value="<?= e($_POST['expense_date'] ?? date('Y-m-d')) ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Paid To / Recipient</label>
                    <input type="text" name="paid_to" class="form-input" placeholder="e.g. Kabul Electricity Co, landlord" value="<?= e($_POST['paid_to'] ?? '') ?>">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Reference / Bill / Invoice Number</label>
                    <input type="text" name="reference_number" class="form-input" placeholder="e.g. Bill#, Invoice#, Voucher#" value="<?= e($_POST['reference_number'] ?? '') ?>">
                </div>

                <div class="col-12">
                    <label class="form-label">Description / Purpose</label>
                    <textarea name="description" class="form-input" rows="3" placeholder="Additional details of expense..."><?= e($_POST['description'] ?? '') ?></textarea>
                </div>

                <div class="col-12 text-end border-top pt-3">
                    <a href="index.php" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Record Expense</button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../../includes/header.php'; ?>
