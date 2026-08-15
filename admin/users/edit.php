<?php
/**
 * Educational Center Management System
 * Edit User Account
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('users_edit');

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$user) {
    redirect(APP_URL . '/404.php');
}

$errors = [];
$status = $user['status'];
$role = $user['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = __('csrf_token_invalid');
    } else {
        $status = trim($_POST['status'] ?? 'active');

        if (!in_array($status, ['active', 'inactive'], true)) {
            $errors[] = "Invalid account status.";
        }

        if (empty($errors)) {
            $stmt = mysqli_prepare($conn, "UPDATE users SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $status, $id);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                log_audit('user_updated', 'users', $id, "Updated user account status for '{$user['username']}' to '{$status}'");
                set_flash('success', "User account status updated successfully!");
                redirect('index.php');
            } else {
                $errors[] = "Failed to update user status: " . mysqli_error($conn);
                mysqli_stmt_close($stmt);
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-bold"><i class="bi bi-pencil me-2 text-primary"></i>Edit User Account Status</h2>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary">Back to Users</a>
                </div>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Username</label>
                        <input type="text" class="form-control bg-light" value="<?= e($user['username']) ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Access Role</label>
                        <input type="text" class="form-control bg-light text-uppercase fw-bold text-primary" value="<?= e($user['role']) ?>" readonly>
                    </div>

                    <div class="mb-4">
                        <label for="status" class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive (Disable Login)</option>
                        </select>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Account Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
