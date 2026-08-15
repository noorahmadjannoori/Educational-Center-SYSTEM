<?php
/**
 * Educational Center Management System
 * Attendance Logs & History Filters
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('attendance_view');

// Fetch filters
$class_filter = (int)($_GET['class_id'] ?? 0);
$student_search = trim($_GET['student'] ?? '');
$from_date = $_GET['from_date'] ?? '';
$to_date = $_GET['to_date'] ?? '';
$status_filter = trim($_GET['status'] ?? '');

$sql = "SELECT a.*, s.student_id, s.full_name AS student_name, c.class_name, u.username AS marked_by_name
        FROM attendance a
        JOIN students s ON a.student_id = s.id
        JOIN classes c ON a.class_id = c.id
        LEFT JOIN users u ON a.marked_by = u.id";

$where_clauses = [];
$params = [];
$types = '';

// Role scoping for Teacher (Teacher only sees assigned classes)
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
if ($student_search !== '') {
    $where_clauses[] = "(s.student_id LIKE ? OR s.full_name LIKE ?)";
    $like = "%$student_search%";
    $params[] = $like; $params[] = $like;
    $types .= 'ss';
}
if ($from_date !== '') {
    $where_clauses[] = "a.attendance_date >= ?";
    $params[] = $from_date;
    $types .= 's';
}
if ($to_date !== '') {
    $where_clauses[] = "a.attendance_date <= ?";
    $params[] = $to_date;
    $types .= 's';
}
if ($status_filter !== '') {
    $where_clauses[] = "a.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}

$sql .= " ORDER BY a.attendance_date DESC, s.student_id ASC";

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
        <h2 class="h3 mb-0"><?= __('attendance') ?> Logs</h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/index.php"><?= __('dashboard') ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= __('attendance') ?></li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2">
        <a href="report.php" class="btn btn-outline-primary"><i class="bi bi-file-earmark-bar-graph me-1"></i>Attendance Reports</a>
        <?php if (has_permission('attendance_add')): ?>
            <a href="take.php" class="btn btn-success"><i class="bi bi-calendar-check me-1"></i>Take Attendance</a>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small text-muted"><?= __('classes') ?></label>
                <select name="class_id" class="form-select">
                    <option value="">-- All Classes --</option>
                    <?php while ($cl = mysqli_fetch_assoc($classes_list)): ?>
                        <option value="<?= $cl['id'] ?>" <?= ($class_filter === (int)$cl['id']) ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Search Student</label>
                <input type="text" name="student" class="form-control" placeholder="ID or name..." value="<?= e($student_search) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">From Date</label>
                <input type="date" name="from_date" class="form-control" value="<?= e($from_date) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">To Date</label>
                <input type="date" name="to_date" class="form-control" value="<?= e($to_date) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted">Status</label>
                <select name="status" class="form-select">
                    <option value="">-- All --</option>
                    <option value="present" <?= ($status_filter === 'present') ? 'selected' : '' ?>><= __('present') ?></option>
                    <option value="absent" <?= ($status_filter === 'absent') ? 'selected' : '' ?>><= __('absent') ?></option>
                    <option value="late" <?= ($status_filter === 'late') ? 'selected' : '' ?>><= __('late') ?></option>
                    <option value="excused" <?= ($status_filter === 'excused') ? 'selected' : '' ?>><= __('excused') ?></option>
                </select>
            </div>
            <div class="col-12 text-end">
                <button type="submit" class="btn btn-primary px-4"><?= __('filter') ?></button>
                <?php if ($class_filter > 0 || $student_search !== '' || $from_date !== '' || $to_date !== '' || $status_filter !== ''): ?>
                    <a href="index.php" class="btn btn-outline-secondary ms-2"><?= __('reset') ?></a>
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
                        <th class="ps-4">Date</th>
                        <th>Student ID</th>
                        <th>Student Name</th>
                        <th>Class</th>
                        <th>Status</th>
                        <th>Remarks</th>
                        <th class="pe-4">Marked By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="ps-4 fw-semibold"><?= format_date($row['attendance_date']) ?></td>
                                <td class="fw-bold text-primary"><?= e($row['student_id']) ?></td>
                                <td class="fw-semibold text-dark"><?= e($row['student_name']) ?></td>
                                <td><?= e($row['class_name']) ?></td>
                                <td>
                                    <?php if ($row['status'] === 'present'): ?>
                                        <span class="badge bg-success"><?= __('present') ?></span>
                                    <?php elseif ($row['status'] === 'absent'): ?>
                                        <span class="badge bg-danger"><?= __('absent') ?></span>
                                    <?php elseif ($row['status'] === 'late'): ?>
                                        <span class="badge bg-warning"><?= __('late') ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-info"><?= __('excused') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?= e($row['remarks'] ?: '-') ?></td>
                                <td class="pe-4 text-muted small"><?= e($row['marked_by_name'] ?: 'System') ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted"><?= __('no_records') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
