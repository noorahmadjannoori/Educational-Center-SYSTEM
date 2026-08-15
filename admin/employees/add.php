<?php
/**
 * Educational Center Management System
 * Register New Non-Teaching Staff Employee
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('employees_add');

// Auto-generate sequential employee ID: EMP-01, EMP-02...
$employee_id = generate_sequential_id($conn, 'EMP-', 'employees', 'employee_id');

$errors = [];
$full_name = '';
$father_name = '';
$gender = 'male';
$date_of_birth = '';
$phone = '';
$address = '';
$position = '';
$joining_date = date('Y-m-d');
$salary = 0.00;
$status = 'active';
$notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = __('csrf_token_invalid');
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $father_name = trim($_POST['father_name'] ?? '');
        $gender = trim($_POST['gender'] ?? 'male');
        $date_of_birth = trim($_POST['date_of_birth'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $position = trim($_POST['position'] ?? '');
        $joining_date = trim($_POST['joining_date'] ?? date('Y-m-d'));
        $salary = (float)($_POST['salary'] ?? 0);
        $status = trim($_POST['status'] ?? 'active');
        $notes = trim($_POST['notes'] ?? '');

        if (empty($full_name)) {
            $errors[] = "Full Name is required.";
        }
        if (empty($father_name)) {
            $errors[] = "Father Name is required.";
        }
        if (empty($phone)) {
            $errors[] = "Phone number is required.";
        }
        if (empty($position)) {
            $errors[] = "Job Position / Title is required.";
        }
        if (empty($joining_date)) {
            $errors[] = "Joining Date is required.";
        }

        // Photo Upload
        $photo_path = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['photo']['tmp_name'];
            $file_name = $_FILES['photo']['name'];
            $file_size = $_FILES['photo']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

            global $ALLOWED_IMAGES;
            if (!array_key_exists($file_ext, $ALLOWED_IMAGES)) {
                $errors[] = "Invalid photo format. Only JPG, PNG, and WEBP images are allowed.";
            } elseif ($file_size > MAX_IMAGE_SIZE) {
                $errors[] = "Photo size exceeds maximum allowed limit (20 MB).";
            } else {
                $target_dir = __DIR__ . '/../../uploads/employees/';
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                $new_filename = 'emp_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
                $target_file = $target_dir . $new_filename;

                if (move_uploaded_file($file_tmp, $target_file)) {
                    $photo_path = 'uploads/employees/' . $new_filename;
                } else {
                    $errors[] = "Failed to upload employee photo.";
                }
            }
        }

        if (empty($errors)) {
            $dob_val = !empty($date_of_birth) ? $date_of_birth : null;

            $stmt = mysqli_prepare($conn, "INSERT INTO employees (employee_id, full_name, father_name, gender, date_of_birth, phone, address, position, joining_date, salary, photo, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssssssssdsss", $employee_id, $full_name, $father_name, $gender, $dob_val, $phone, $address, $position, $joining_date, $salary, $photo_path, $notes, $status);

            if (mysqli_stmt_execute($stmt)) {
                $employee_db_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                log_audit('employee_created', 'employees', $employee_db_id, "Registered staff employee {$employee_id} - {$full_name}");
                set_flash('success', "Employee {$employee_id} ({$full_name}) registered successfully!");
                redirect('view.php?id=' . $employee_db_id);
            } else {
                $errors[] = "Database error: " . mysqli_error($conn);
                mysqli_stmt_close($stmt);
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>Register New Staff Employee</h2>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary">Back to Employees Directory</a>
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

                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                    <div class="alert alert-light border mb-4">
                        <span class="text-muted small">Auto-Generated Employee Code:</span>
                        <h4 class="fw-bold text-info mb-0"><?= e($employee_id) ?></h4>
                    </div>

                    <h5 class="h6 fw-bold text-dark border-bottom pb-2 mb-3"><i class="bi bi-person me-1"></i>Personal Information</h5>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="full_name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($full_name) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="father_name" class="form-label fw-semibold">Father Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="father_name" name="father_name" value="<?= e($father_name) ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="gender" class="form-label fw-semibold">Gender <span class="text-danger">*</span></label>
                            <select class="form-select" id="gender" name="gender" required>
                                <option value="male" <?= $gender === 'male' ? 'selected' : '' ?>><?= __('male') ?></option>
                                <option value="female" <?= $gender === 'female' ? 'selected' : '' ?>><?= __('female') ?></option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label for="date_of_birth" class="form-label fw-semibold">Date of Birth</label>
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" value="<?= e($date_of_birth) ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="phone" class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= e($phone) ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="address" class="form-label fw-semibold">Address</label>
                        <textarea class="form-control" id="address" name="address" rows="2"><?= e($address) ?></textarea>
                    </div>

                    <h5 class="h6 fw-bold text-dark border-bottom pb-2 mb-3 mt-4"><i class="bi bi-briefcase me-1"></i>Position & Payroll</h5>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="position" class="form-label fw-semibold">Job Position / Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="position" name="position" placeholder="e.g. Accountant, Receptionist, Security, Cleaner" value="<?= e($position) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="salary" class="form-label fw-semibold">Base Monthly Salary (AFN)</label>
                            <input type="number" step="0.01" min="0" class="form-control fw-bold text-success" id="salary" name="salary" value="<?= e($salary) ?>">
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="joining_date" class="form-label fw-semibold">Joining Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="joining_date" name="joining_date" value="<?= e($joining_date) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="photo" class="form-label fw-semibold">Employee Photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label fw-semibold">Administrative Remarks / Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"><?= e($notes) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Employee Registration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
