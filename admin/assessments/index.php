<?php
/**
 * Educational Center Management System
 * Assessments Directory - List of Exams & Quizzes
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('assessments_view');

$class_filter = (int)($_GET['class_id'] ?? 0);
$type_filter = trim($_GET['type'] ?? '');

$sql = "SELECT a.*, c.class_name, co.name AS course_name, u.username AS creator_name,
               (SELECT COUNT(*) FROM assessment_results ar WHERE ar.assessment_id = a.id) AS results_count
        FROM assessments a
        JOIN classes c ON a.class_id = c.id
        JOIN courses co ON c.course_id = co.id
        LEFT JOIN users u ON a.created_by = u.id";

$where_clauses = [];
$params = [];
$types = '';

// Role scoping: Teacher only sees assessments of their own assigned classes
if (current_user_role() === 'teacher') {
    $teacher_id = current_teacher_id();
    $where_clauses[] = "c.teacher_id = ?";
    $params[] = $teacher_id;
    $types .= 'i';
}

if ($class_filter > 0) {
    $where_clauses[] = "a.class_id = ?";
    $params[] = $class_filter;
    $types .= 'i';
}
if ($type_filter !== '') {
    $where_clauses[] = "a.assessment_type = ?";
    $params[] = $type_filter;
    $types .= 's';
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY a.assessment_date DESC, a.id DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($stmt && !empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Fetch Class Dropdown list based on Role Scope
$class_sql = "SELECT id, class_name FROM classes WHERE status = 'active'";
if (current_user_role() === 'teacher') {
    $class_sql .= " AND teacher_id = " . (int)current_teacher_id();
}
$class_sql .= " ORDER BY class_name ASC";
$classes_list = mysqli_query($conn, $class_sql);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0">Exams & Quizzes Assessments</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/index.php"><?= __('dashboard') ?></a></li>
                <li class="breadcrumb-item active" aria-current="page">Assessments</li>
            </ol>
        </nav>
    </div>
    <?php if (has_permission('assessments_add')): ?>
        <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i><?= __('add_new') ?></a>
    <?php endif; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-center">
            <div class="col-md-5">
                <label class="form-label small text-muted"><?= __('classes') ?></label>
                <select name="class_id" class="form-select">
                    <option value="">-- All Classes --</option>
                    <?php while ($cl = mysqli_fetch_assoc($classes_list)): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($class_filter === (int)$cl['id']) ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Assessment Type</label>
                <select name="type" class="form-select">
                    <option value="">-- All Types --</option>
                    <option value="quiz" <?= ($type_filter === 'quiz') ? 'selected' : '' ?>><?= __('quiz') ?></option>
                    <option value="monthly" <?= ($type_filter === 'monthly') ? 'selected' : '' ?>>Monthly Exam</option>
                    <option value="final" <?= ($type_filter === 'final') ? 'selected' : '' ?>>Final Exam</option>
                    <option value="other" <?= ($type_filter === 'other') ? 'selected' : '' ?>>Other Assessment</option>
                </select>
            </div>
            <div class="col-md-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary w-100"><?= __('filter') ?></button>
                <?php if ($class_filter > 0 || $type_filter !== ''): ?>
                    <a href="index.php" class="btn btn-outline-secondary w-100"><?= __('reset') ?></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th class="ps-4">Assessment Title</th>
                        <th>Class & Course</th>
                        <th>Type</th>
                        <th>Date</th>
                        <th>Max Marks</th>
                        <th>Grading Roster</th>
                        <th><?= __('status') ?></th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?= e($row['title']) ?></div>
                                    <span class="text-muted small">#<?= $row['id'] ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark"><?= e($row['class_name']) ?></div>
                                    <span class="text-muted small"><?= e($row['course_name']) ?></span>
                                </td>
                                <td class="text-uppercase fw-semibold small text-muted"><?= e($row['assessment_type']) ?></td>
                                <td class="small"><?= format_date($row['assessment_date']) ?></td>
                                <td class="fw-bold text-dark"><?= (float)$row['total_marks'] ?></td>
                                <td>
                                    <?php if ($row['results_count'] > 0): ?>
                                        <span class="badge bg-success"><?= $row['results_count'] ?> Graded</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning">Not Graded</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($row['status'] === 'published'): ?>
                                        <span class="badge bg-success">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-flex justify-content-end gap-1">
                                        <a href="results.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-info" title="View Results"><i class="bi bi-award-fill"></i> View</a>
                                        <?php if (has_permission('results_add')): ?>
                                            <a href="marks.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-success" title="Enter Marks"><i class="bi bi-pencil-square"></i> Marks</a>
                                        <?php endif; ?>
                                        <?php if (has_permission('assessments_edit')): ?>
                                            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                        <?php endif; ?>
                                        <?php if (has_permission('assessments_delete')): ?>
                                            <form method="POST" action="delete.php" onsubmit="return confirm('<?= __('delete_confirm') ?>');" class="d-inline">
                                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted"><?= __('no_records') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
