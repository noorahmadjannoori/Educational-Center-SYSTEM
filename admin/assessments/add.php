<?php
/**
 * Educational Center Management System
 * Add New Assessment (Quiz / Exam)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('assessments_add');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "CSRF verification failed.";
    }

    $class_id = (int)($_POST['class_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $assessment_type = $_POST['type'] ?? 'quiz';
    $total_marks = (float)($_POST['total_marks'] ?? 100.00);
    $assessment_date = $_POST['assessment_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');
    $status = $_POST['status'] ?? 'draft';

    // Verify class ownership for Teacher role
    if (current_user_role() === 'teacher') {
        $teacher_id = current_teacher_id();
        $stmt_verify = mysqli_prepare($conn, "SELECT id FROM classes WHERE id = ? AND teacher_id = ? AND status = 'active' LIMIT 1");
        mysqli_stmt_bind_param($stmt_verify, "ii", $class_id, $teacher_id);
        mysqli_stmt_execute($stmt_verify);
        mysqli_stmt_store_result($stmt_verify);
        $owned = (mysqli_stmt_num_rows($stmt_verify) > 0);
        mysqli_stmt_close($stmt_verify);
        if (!$owned) {
            $errors[] = "Access Denied: You cannot create an assessment for classes not assigned to you.";
        }
    }

    if ($class_id <= 0) {
        $errors[] = "Please select a valid Class.";
    }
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
        mysqli_begin_transaction($conn);
        try {
            $user_id = current_user_id();

            // Get teacher_id for the class
            $teacher_stmt = mysqli_prepare($conn, "SELECT teacher_id FROM classes WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($teacher_stmt, "i", $class_id);
            mysqli_stmt_execute($teacher_stmt);
            $res_t = mysqli_stmt_get_result($teacher_stmt);
            $class_row = mysqli_fetch_assoc($res_t);
            $teacher_id = $class_row['teacher_id'] ?? null;
            mysqli_stmt_close($teacher_stmt);

            $stmt = mysqli_prepare($conn, "INSERT INTO assessments (class_id, teacher_id, title, assessment_type, total_marks, assessment_date, description, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "iissdsssi", $class_id, $teacher_id, $title, $assessment_type, $total_marks, $assessment_date, $description, $status, $user_id);
            mysqli_stmt_execute($stmt);
            $id = mysqli_insert_id($conn);
            mysqli_stmt_close($stmt);

            mysqli_commit($conn);
            log_audit("assessment_created", "assessments", $id, "Created " . $assessment_type . " assessment: " . $title . " for class #" . $class_id);
            set_flash("Assessment successfully created.", "success");
            redirect("index.php");

        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = "Database transaction failed: " . $e->getMessage();
        }
    }
}

// Fetch available classes based on Role scope
$class_sql = "SELECT c.id, c.class_name, co.name AS course_name FROM classes c JOIN courses co ON c.course_id = co.id WHERE c.status = 'active'";
if (current_user_role() === 'teacher') {
    $class_sql .= " AND c.teacher_id = " . (int)current_teacher_id();
}
$class_sql .= " ORDER BY c.class_name ASC";
$classes_list = mysqli_query($conn, $class_sql);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm mb-2"><i class="bi bi-arrow-left me-1"></i>Back to List</a>
    <h2 class="h3 mb-0"><?= __('add_new') ?> Assessment</h2>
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
                    <label class="form-label"><?= __('classes') ?> <span class="text-danger">*</span></label>
                    <select name="class_id" class="form-select" required>
                        <option value="">-- Select Class --</option>
                        <?php while ($cl = mysqli_fetch_assoc($classes_list)): ?>
                            <option value="<?= $cl['id'] ?>" <?= (isset($_POST['class_id']) && (int)$_POST['class_id'] === (int)$cl['id']) ? 'selected' : '' ?>><?= e($cl['class_name']) ?> (<?= e($cl['course_name']) ?>)</option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Assessment Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Vocabulary Quiz 1, Midterm Exam" value="<?= e($_POST['title'] ?? '') ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Assessment Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        <option value="quiz" <?= (isset($_POST['type']) && $_POST['type'] === 'quiz') ? 'selected' : '' ?>><?= __('quiz') ?></option>
                        <option value="monthly" <?= (isset($_POST['type']) && $_POST['type'] === 'monthly') ? 'selected' : '' ?>>Monthly Exam</option>
                        <option value="final" <?= (isset($_POST['type']) && $_POST['type'] === 'final') ? 'selected' : '' ?>>Final Exam</option>
                        <option value="other" <?= (isset($_POST['type']) && $_POST['type'] === 'other') ? 'selected' : '' ?>>Other Assessment</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Total Marks <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="1" name="total_marks" class="form-control" placeholder="e.g. 100" value="<?= e($_POST['total_marks'] ?? '100.00') ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Assessment Date <span class="text-danger">*</span></label>
                    <input type="date" name="assessment_date" class="form-control" value="<?= e($_POST['assessment_date'] ?? date('Y-m-d')) ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label"><?= __('status') ?> <span class="text-danger">*</span></label>
                    <select name="status" class="form-select">
                        <option value="draft">Draft (Private)</option>
                        <option value="published">Published (Visible to Students)</option>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label"><?= __('description') ?></label>
                    <input type="text" name="description" class="form-control" placeholder="e.g. Coverage Chapters 1-4" value="<?= e($_POST['description'] ?? '') ?>">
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
