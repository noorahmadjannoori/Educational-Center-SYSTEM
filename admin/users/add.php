<?php
/**
 * Educational Center Management System
 * Add User Account
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('users_add');

$errors = [];
$username = '';
$role = 'admin';
$status = 'active';
$teacher_id = 0;
$student_id = 0;

// Fetch teachers for dropdown
$teachers = [];
$t_res = mysqli_query($conn, "SELECT id, teacher_id, full_name FROM teachers WHERE status = 'active' ORDER BY full_name ASC");
if ($t_res) {
    while ($r = mysqli_fetch_assoc($t_res)) $teachers[] = $r;
}

// Fetch students for dropdown
$students = [];
$s_res = mysqli_query($conn, "SELECT id, student_id, full_name FROM students WHERE status = 'active' ORDER BY full_name ASC");
if ($s_res) {
    while ($r = mysqli_fetch_assoc($s_res)) $students[] = $r;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = __('csrf_token_invalid');
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $role = trim($_POST['role'] ?? 'admin');
        $status = trim($_POST['status'] ?? 'active');
        $teacher_id = (int)($_POST['teacher_id'] ?? 0);
        $student_id = (int)($_POST['student_id'] ?? 0);

        if (empty($username)) {
            $errors[] = "Username is required.";
        } else {
            // Check username uniqueness
            $chk_stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ? LIMIT 1");
            mysqli_stmt_bind_param($chk_stmt, "s", $username);
            mysqli_stmt_execute($chk_stmt);
            $chk_res = mysqli_stmt_get_result($chk_stmt);
            if (mysqli_num_rows($chk_res) > 0) {
                $errors[] = "Username '{$username}' is already taken.";
            }
            mysqli_stmt_close($chk_stmt);
        }

        if (empty($password)) {
            $errors[] = "Password is required.";
        } elseif (strlen($password) < 6) {
            $errors[] = "Password must be at least 6 characters long.";
        } elseif ($password !== $confirm_password) {
            $errors[] = "Password confirmation does not match.";
        }

        if (!in_array($role, ['admin', 'teacher', 'student'], true)) {
            $errors[] = "Invalid user role selected.";
        }

        if ($role === 'teacher' && $teacher_id <= 0) {
            $errors[] = "Please select a teaching faculty member to link with this account.";
        }

        if ($role === 'student' && $student_id <= 0) {
            $errors[] = "Please select a student to link with this account.";
        }

        if (empty($errors)) {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $link_teacher = ($role === 'teacher') ? $teacher_id : null;
            $link_student = ($role === 'student') ? $student_id : null;

            $stmt = mysqli_prepare($conn, "INSERT INTO users (username, password, role, teacher_id, student_id, status) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssiss", $username, $password_hash, $role, $link_teacher, $link_student, $status);

            if (mysqli_stmt_execute($stmt)) {
                $new_id = mysqli_insert_id($conn);
                mysqli_stmt_close($stmt);

                log_audit('user_created', 'users', $new_id, "Created user account '{$username}' with role '{$role}'");
                set_flash('success', "User account '{$username}' created successfully!");
                redirect('index.php');
            } else {
                $errors[] = "Failed to create user account: " . mysqli_error($conn);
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
                    <h2 class="h5 mb-0 fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>Create New User Account</h2>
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
                        <label for="username" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>" required autocomplete="off">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="col-md-6">
                            <label for="confirm_password" class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="role" class="form-label fw-semibold">User Access Role <span class="text-danger">*</span></label>
                            <select class="form-select" id="role" name="role" onchange="toggleRoleLinks()" required>
                                <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrator</option>
                                <option value="teacher" <?= $role === 'teacher' ? 'selected' : '' ?>>Teacher Faculty</option>
                                <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="status" class="form-label fw-semibold">Account Status <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                    </div>

                    <!-- Teacher Selection Link -->
                    <div class="mb-3 <?= $role !== 'teacher' ? 'd-none' : '' ?>" id="teacher_link_div">
                        <label for="teacher_id" class="form-label fw-semibold">Link to Teacher Profile <span class="text-danger">*</span></label>
                        <select class="form-select" id="teacher_id" name="teacher_id">
                            <option value="0">-- Select Teacher Faculty Member --</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?= $t['id'] ?>" <?= $teacher_id == $t['id'] ? 'selected' : '' ?>><?= e($t['teacher_id'] . ' - ' . $t['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Student Selection Link -->
                    <div class="mb-4 <?= $role !== 'student' ? 'd-none' : '' ?>" id="student_link_div">
                        <label for="student_id" class="form-label fw-semibold">Link to Student Profile <span class="text-danger">*</span></label>
                        <select class="form-select" id="student_id" name="student_id">
                            <option value="0">-- Select Enrolled Student --</option>
                            <?php foreach ($students as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $student_id == $s['id'] ? 'selected' : '' ?>><?= e($s['student_id'] . ' - ' . $s['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="index.php" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Create User Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function toggleRoleLinks() {
    var role = document.getElementById('role').value;
    var tDiv = document.getElementById('teacher_link_div');
    var sDiv = document.getElementById('student_link_div');

    tDiv.classList.add('d-none');
    sDiv.classList.add('d-none');

    if (role === 'teacher') {
        tDiv.classList.remove('d-none');
    } else if (role === 'student') {
        sDiv.classList.remove('d-none');
    }
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
