<?php
/**
 * Educational Center Management System
 * Edit Teacher Faculty Profile
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('teachers_edit');

$id = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM teachers WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$tch = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$tch) {
    redirect(APP_URL . '/404.php');
}

$errors = [];
$full_name = $tch['full_name'];
$father_name = $tch['father_name'];
$gender = $tch['gender'];
$date_of_birth = $tch['date_of_birth'];
$phone = $tch['phone'];
$address = $tch['address'];
$qualification = $tch['qualification'];
$specialization = $tch['specialization'];
$joining_date = $tch['joining_date'];
$salary = $tch['salary'];
$status = $tch['status'];
$notes = $tch['notes'];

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
        $joining_date = trim($_POST['joining_date'] ?? '');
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
        if (empty($qualification)) {
            $errors[] = "Qualification is required.";
        }
        if (empty($specialization)) {
            $errors[] = "Specialization is required.";
        }

        // Photo Upload
        $photo_path = $tch['photo'];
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
                    if (!empty($tch['photo']) && file_exists(__DIR__ . '/../../' . $tch['photo'])) {
                        @unlink(__DIR__ . '/../../' . $tch['photo']);
                    }
                    $photo_path = 'uploads/teachers/' . $new_filename;
                } else {
                    $errors[] = "Failed to upload teacher photo.";
                }
            }
        }

        if (empty($errors)) {
            $dob_val = !empty($date_of_birth) ? $date_of_birth : null;

            $stmt = mysqli_prepare($conn, "UPDATE teachers SET full_name = ?, father_name = ?, gender = ?, date_of_birth = ?, phone = ?, address = ?, qualification = ?, specialization = ?, joining_date = ?, salary = ?, photo = ?, notes = ?, status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssssssssdsssi", $full_name, $father_name, $gender, $dob_val, $phone, $address, $qualification, $specialization, $joining_date, $salary, $photo_path, $notes, $status, $id);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                log_audit('teacher_updated', 'teachers', $id, "Updated profile for teacher {$tch['teacher_id']}");
                set_flash('success', "Teacher profile updated successfully!");
                redirect('view.php?id=' . $id);
            } else {
                $errors[] = "Failed to update teacher profile: " . mysqli_error($conn);
                mysqli_stmt_close($stmt);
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
                    <h2 class="h5 mb-0 fw-bold"><i class="bi bi-pencil me-2 text-primary"></i>Edit Teacher Profile: <?= e($tch['teacher_id']) ?></h2>
                    <a href="view.php?id=<?= $id ?>" class="btn btn-sm btn-outline-secondary">Back to Profile</a>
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

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="qualification" class="form-label fw-semibold">Qualification <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="qualification" name="qualification" value="<?= e($qualification) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="specialization" class="form-label fw-semibold">Specialization <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="specialization" name="specialization" value="<?= e($specialization) ?>" required>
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
                        <label for="photo" class="form-label fw-semibold">Update Photo</label>
                        <input type="file" class="form-control" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                    </div>

                    <div class="mb-4">
                        <label for="notes" class="form-label fw-semibold">Administrative Remarks / Notes</label>
                        <textarea class="form-control" id="notes" name="notes" rows="2"><?= e($notes) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <a href="view.php?id=<?= $id ?>" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
