<?php
/**
 * Educational Center Management System
 * Edit Assessment
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('assessments_edit');

$id = (int)($_GET['id'] ?? 0);

$stmt_fetch = mysqli_prepare($conn, "SELECT * FROM assessments WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_fetch, "i", $id);
mysqli_stmt_execute($stmt_fetch);
$res = mysqli_stmt_get_result($stmt_fetch);
$assessment = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt_fetch);

if (!$assessment) {
    redirect(APP_URL . '/404.php');
}

// Verify class ownership for Teacher role
if (current_user_role() === 'teacher') {
    $teacher_id = current_teacher_id();
    $stmt_verify = mysqli_prepare($conn, "SELECT id FROM classes WHERE id = ? AND teacher_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_verify, "ii", $assessment['class_id'], $teacher_id);
    mysqli_stmt_execute($stmt_verify);
    mysqli_stmt_store_result($stmt_verify);
    $owned = (mysqli_stmt_num_rows($stmt_verify) > 0);
    mysqli_stmt_close($stmt_verify);
    if (!$owned) {
        set_flash("Access Denied: You cannot edit assessments for classes not assigned to you.", "danger");
        redirect("index.php");
    }
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF verification failed.";
    }

    $title = trim($_POST['title'] ?? '');
    $assessment_type = $_POST['type'] ?? 'quiz';
    $total_marks = (float)($_POST['total_marks'] ?? 100.00);
    $assessment_date = $_POST['assessment_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'draft';

    if (empty($title)) {
        $errors[] = "Assessment Title is required.";
    }
    if (!in_array($assessment_type, ['quiz', 'monthly', 'final', 'other'])) {
        $errors[] = "Invalid assessment type selected.";
    }
    if ($total_marks <= 0) {
        $errors[] = "Total Marks must be greater than zero.";
    }
    if (empty($assessment_date)) {
        $errors[] = "Assessment Date is required.";
    }
    if (!in_array($status, ['draft', 'published'])) {
        $errors[] = "Invalid status selected.";
    }

    if (empty($errors)) {
        $stmt = mysqli_prepare($conn, "UPDATE assessments SET title = ?, assessment_type = ?, total_marks = ?, assessment_date = ?, description = ?, status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "ssdsssi", $title, $assessment_type, $total_marks, $assessment_date, $description, $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            log_audit("assessment_updated", "assessments", $id, "Updated assessment: " . $title);
            set_flash("Assessment successfully updated.", "success");
            redirect("index.php");
        } else {
            $errors[] = "Failed to update the record in the database.";
        }
        mysqli_stmt_close($stmt);
    }
}

$classes = mysqli_query($conn, "SELECT c.id, c.class_name, co.name AS course_name FROM classes c JOIN courses co ON c.course_id = co.id WHERE c.id = " . $assessment['class_id']);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    <h2 class="h3 mb-0"><?= __('edit') ?> Assessment: <?= e($assessment['title']) ?></h2>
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

<div class="card shadow-sm">
    <div class="card-body">
        <form method="POST">
            <?php csrf_field(); ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label"><?= __('classes') ?></label>
                    <select class="form-select bg-light" disabled>
                        <?php while ($cl = mysqli_fetch_assoc($classes)): ?>
                            <option value="<?= $cl['id'] ?>" selected><?= e($cl['class_name']) ?> (<?= e($cl['course_name']) ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Assessment Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Vocabulary Quiz 1, Midterm Exam" value="<?= e($_POST['title'] ?? $assessment['title']) ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Assessment Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        <option value="quiz" <?= (($assessment['assessment_type'] === 'quiz') ? 'selected' : '') ?>><?= __('quiz') ?></option>
                        <option value="monthly" <?= (($assessment['assessment_type'] === 'monthly') ? 'selected' : '') ?>>Monthly Exam</option>
                        <option value="final" <?= (($assessment['assessment_type'] === 'final') ? 'selected' : '') ?>>Final Exam</option>
                        <option value="other" <?= (($assessment['assessment_type'] === 'other') ? 'selected' : '') ?>>Other Assessment</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Total Marks <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="1" name="total_marks" class="form-control" placeholder="e.g. 100" value="<?= e($_POST['total_marks'] ?? $assessment['total_marks']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Assessment Date <span class="text-danger">*</span></label>
                    <input type="date" name="assessment_date" class="form-control" value="<?= e($_POST['assessment_date'] ?? $assessment['assessment_date']) ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label"><?= __('status') ?> <span class="text-danger">*</span></label>
                    <select name="status" class="form-select">
                        <option value="draft" <?= ($assessment['status'] === 'draft') ? 'selected' : '' ?>>Draft (Private)</option>
                        <option value="published" <?= ($assessment['status'] === 'published') ? 'selected' : '' ?>>Published (Visible to Students)</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label"><?= __('description') ?></label>
                    <input type="text" name="description" class="form-control" placeholder="e.g. Coverage Chapters 1-4" value="<?= e($_POST['description'] ?? $assessment['description']) ?>">
                </div>

                <div class="col-12 text-end border-top pt-3">
                    <a href="index.php" class="btn btn-outline-secondary me-2">Cancel</a>
                    <button type="submit" class="btn btn-primary"><?= __('save') ?></button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
