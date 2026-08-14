<?php
/**
 * Educational Center Management System
 * Expense Categories Management (Predefined & Custom)
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/lang.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_login();
require_permission('expenses_view'); // Uses parent view permission

$errors = [];
$success_msg = '';

// Handle Add/Edit Categories
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_save'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');

    $cat_id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if (empty($name)) {
        $errors[] = "Category name is required.";
    }

    if (empty($errors)) {
        if ($cat_id > 0) {
            // Edit Category
            $stmt = mysqli_prepare($conn, "UPDATE `expense_categories` SET `name` = ?, `description` = ?, `status` = ?, `updated_at` = CURRENT_TIMESTAMP WHERE `id` = ?");
            mysqli_stmt_bind_param($stmt, "sssi", $name, $description, $status, $cat_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            log_audit("expense_category_updated", "finance", $cat_id, "Updated expense category: $name");
            $success_msg = "Expense category updated successfully.";
        } else {
            // Insert Category
            $stmt = mysqli_prepare($conn, "INSERT INTO `expense_categories` (`name`, `description`, `status`) VALUES (?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sss", $name, $description, $status);
            mysqli_stmt_execute($stmt);
            $new_id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);
            log_audit("expense_category_created", "finance", $new_id, "Created expense category: $name");
            $success_msg = "Expense category created successfully.";
        }
    }
}

// Handle Status Toggle (Deactivate)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_toggle_status'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    $cat_id = (int)($_POST['id'] ?? 0);
    $new_status = $_POST['status'] === 'active' ? 'active' : 'inactive';

    if ($cat_id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE `expense_categories` SET `status` = ?, `updated_at` = CURRENT_TIMESTAMP WHERE `id` = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_status, $cat_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        log_audit("expense_category_status", "finance", $cat_id, "Toggled status of expense category ID $cat_id to $new_status");
        $success_msg = "Category status updated successfully.";
    }
}

// Fetch all expense categories
$categories = [];
$res = mysqli_query($conn, "SELECT ec.*,
                                  (SELECT COUNT(*) FROM expenses ex WHERE ex.category_id = ec.id) AS transaction_count
                           FROM expense_categories ec ORDER BY ec.name ASC");
while ($row = mysqli_fetch_assoc($res)) {
    $categories[] = $row;
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to Expenses</a>
        <h2 class="h3 mb-0">Expense Categories</h2>
    </div>
    <button type="button" class="btn btn-primary" onclick="openCategoryModal(0, '', '', 'active')">
        <i class="bi bi-plus-circle me-1"></i>Add Category
    </button>
</div>

<?php if ($success_msg !== ''): ?>
    <div class="alert alert-success"><?= e($success_msg) ?></div>
<?php endif; ?>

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
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Associated Transactions</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($categories)): ?>
                        <?php foreach ($categories as $row): ?>
                            <tr>
                                <td class="fw-bold text-dark"><?= e($row['name']) ?></td>
                                <td class="small text-muted"><?= e($row['description'] ?? '-') ?></td>
                                <td class="fw-semibold text-primary"><?= (int)$row['transaction_count'] ?> records</td>
                                <td>
                                    <?php if ($row['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-action btn-outline-primary" title="Edit Category"
                                                onclick="openCategoryModal(<?= $row['id'] ?>, '<?= e(addslashes($row['name'])) ?>', '<?= e(addslashes($row['description'])) ?>', '<?= $row['status'] ?>')">
                                            <i class="bi bi-pencil"></i>
                                        </button>

                                        <!-- Deactivate / Toggle Status -->
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                                            <input type="hidden" name="action_toggle_status" value="1">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $row['status'] === 'active' ? 'inactive' : 'active' ?>">
                                            <button type="submit" class="btn btn-action <?= $row['status'] === 'active' ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= $row['status'] === 'active' ? 'Deactivate' : 'Activate' ?>">
                                                <i class="bi <?= $row['status'] === 'active' ? 'bi-slash-circle' : 'bi-check-circle' ?>"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">No expense categories found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Add / Edit Category -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="categoryModalLabel">Expense Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                    <input type="hidden" name="action_save" value="1">
                    <input type="hidden" name="id" id="modal_cat_id" value="0">

                    <div class="mb-3">
                        <label class="form-label">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="modal_cat_name" class="form-input" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" id="modal_cat_description" class="form-input" rows="3"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="modal_cat_status" class="form-select" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openCategoryModal(id, name, desc, status) {
    document.getElementById('modal_cat_id').value = id;
    document.getElementById('modal_cat_name').value = name;
    document.getElementById('modal_cat_description').value = desc;
    document.getElementById('modal_cat_status').value = status;

    const label = id > 0 ? 'Edit Expense Category' : 'Add Expense Category';
    document.getElementById('categoryModalLabel').textContent = label;

    const modal = new bootstrap.Modal(document.getElementById('categoryModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
