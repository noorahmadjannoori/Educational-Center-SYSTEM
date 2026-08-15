<?php
/**
 * Educational Center Management System
 * Register New Teacher Faculty Member
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('teachers_add');

// Auto-generate sequential teacher ID: TCH-01, TCH-02...
$teacher_id = generate_sequential_id($conn, 'TCH-', 'teachers', 'teacher_id');

$errors = [];
$full_name = '';
$father_name = '';
$gender = 'male';
$date_of_birth = '';
$phone = '';
$address = '';
$qualification = '';
$specialization = '';
$joining_date = date('Y-m-d');
$salary = 0.00;
$status = 'active';
$notes = '';

$create_account = false;
$username = strtolower($teacher_id);
$password = '';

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
        $qualification = trim($_POST['qualification'] ?? '');
        $specialization = trim($_POST['specialization'] ?? '');
        $joining_date = trim($_POST['joining_date'] ?? date('Y-m-d'));
        $salary = (float)($_POST['salary'] ?? 0);
        $status = trim($_POST['status'] ?? 'active');
        $notes = trim($_POST['notes'] ?? '');

        $create_account = isset($_POST['create_account']);
        $username = trim($_POST['username'] ?? strtolower($teacher_id));
        $password = $_POST['password'] ?? '';

        if (empty($full_name)) {
            $errors[] = "Full Name is required.";
        }
        if (empty($father_name)) {
            $errors[] = "Father Name is required.";
        }
        if (empty($phone)) {
            $errors[] = "Phone number is required.";
        }
        if (empty($qualification)) {
            $errors[] = "Qualification is required.";
        }
        if (empty($specialization)) {
            $errors[] = "Specialization is required.";
        }
        if (empty($joining_date)) {
            $errors[] = "Joining Date is required.";
        }

        if ($create_account) {
            if (empty($username)) {
                $errors[] = "Username is required for teacher login account.";
            } else {
                $chk_u = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
                mysqli_stmt_bind_param($chk_u, "s", $username);
                mysqli_stmt_execute($chk_u);
                if (mysqli_num_rows(mysqli_stmt_get_result($chk_u)) > 0) {
                    $errors[] = "Username '{$username}' is already taken.";
                }
                mysqli_stmt_close($chk_u);
            }
            if (empty($password) || strlen($password) < 6) {
                $errors[] = "Password must be at least 6 characters long.";
            }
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
                $target_dir = __DIR__ . '/../../uploads/teachers/';
                if (!is_dir($target_dir)) {
                    mkdir($target_dir, 0755, true);
                }
                $new_filename = 'tch_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
                $target_file = $target_dir . $new_filename;

                if (move_uploaded_file($file_tmp, $target_file)) {
                    $photo_path = 'uploads/teachers/' . $new_filename;
                } else {
                    $errors[] = "Failed to upload teacher photo.";
                }
            }
        }

        if (empty($errors)) {
            mysqli_begin_transaction($conn);
            try {
                $dob_val = !empty($date_of_birth) ? $date_of_birth : null;

                // 1. Insert Teacher Record
                $stmt = mysqli_prepare($conn, "INSERT INTO teachers (teacher_id, full_name, father_name, gender, date_of_birth, phone, address, qualification, specialization, joining_date, salary, photo, notes, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssssssssdssss", $teacher_id, $full_name, $father_name, $gender, $dob_val, $phone, $address, $qualification, $specialization, $joining_date, $salary, $photo_path, $notes, $status);
                mysqli_stmt_execute($stmt);
                $teacher_db_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                // 2. Optionally Create Linked User Account
                if ($create_account) {
                    $pass_hash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt_u = mysqli_prepare($conn, "INSERT INTO users (username, password, role, teacher_id, status) VALUES (?, ?, 'teacher', ?, 'active')");
                    mysqli_stmt_bind_param($stmt_u, "ssi", $username, $pass_hash, $teacher_db_id);
                    mysqli_stmt_execute($stmt_u);
                    mysqli_stmt_close($stmt_u);
                }

                mysqli_commit($conn);

                log_audit('teacher_created', 'teachers', $teacher_db_id, "Registered teacher {$teacher_id} - {$full_name}");
                set_flash('success', "Teacher {$teacher_id} ({$full_name}) registered successfully!");
                redirect('view.php?id=' . $teacher_db_id);
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $errors[] = "Database error: " . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>Register New Teacher Faculty Member</h2>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary">Back to Teachers Directory</a>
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
                        <span class="text-muted small">Auto-Generated Teacher Code:</span>
                        <h4 class="fw-bold text-primary mb-0"><?= e($teacher_id) ?></h4>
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

                    <h5 class="h6 fw-bold text-dark border-bottom pb-2 mb-3 mt-4"><i class="bi bi-briefcase me-1"></i>Professional Details & Payroll</h5>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="qualification" class="form-label fw-semibold">Academic Qualification <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="qualification" name="qualification" placeholder="e.g. Bachelor of Computer Science" value="<?= e($qualification) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="specialization" class="form-label fw-semibold">Specialization / Subjects <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="specialization" name="specialization" placeholder="e.g. English Grammar, IELTS, Web Dev" value="<?= e($specialization) ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label for="joining_date" class="form-label fw-semibold">Joining Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="joining_date" name="joining_date" value="<?= e($joining_date) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label for="salary" class="form-label fw-semibold">Base Monthly Salary (AFN)</label>
                            <input type="number" step="0.01" min="0" class="form-control fw-bold text-success" id="salary" name="salary" value="<?= e($salary) ?>">
                        </div>
                        <div class="col-md-4">
                            <label for="status" class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="photo" class="form-label fw-semibold">Teacher Photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                    </div>

                    <h5 class="h6 fw-bold text-dark border-bottom pb-2 mb-3 mt-4"><i class="bi bi-key me-1"></i>Teacher Portal Account</h5>

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="create_account" id="create_account" value="1" <?= $create_account ? 'checked' : '' ?> onchange="document.getElementById('account_fields').classList.toggle('d-none', !this.checked)">
                        <label class="form-check-label fw-semibold text-primary" for="create_account">
                            Create a login account for teacher faculty portal
                        </label>
                    </div>

                    <div id="account_fields" class="row g-3 mb-4 <?= !$create_account ? 'd-none' : '' ?>">
                        <div class="col-md-6">
                            <label for="username" class="form-label fw-semibold">Portal Username</label>
                            <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold">Portal Password</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="At least 6 characters">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Teacher Registration</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
