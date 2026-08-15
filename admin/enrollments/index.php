<?php
/**
 * Educational Center Management System
 * Academic Course Enrollments Directory
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('enrollments_view');

$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$class_filter = (int)($_GET['class_id'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where_clauses[] = "(s.student_id LIKE ? OR s.full_name LIKE ? OR cl.class_name LIKE ? OR co.name LIKE ?)";
    $s_param = "%{$search}%";
    $params[] = $s_param;
    $params[] = $s_param;
    $params[] = $s_param;
    $params[] = $s_param;
    $types .= "ssss";
}

if ($status_filter !== '') {
    $where_clauses[] = "e.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($class_filter > 0) {
    $where_clauses[] = "e.class_id = ?";
    $params[] = $class_filter;
    $types .= "i";
}

$where_sql = implode(" AND ", $where_clauses);

// Count total
$count_sql = "SELECT COUNT(*) AS total
              FROM enrollments e
              JOIN students s ON e.student_id = s.id
              JOIN classes cl ON e.class_id = cl.id
              JOIN courses co ON cl.course_id = co.id
              WHERE {$where_sql}";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$total_records = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$total_pages = ceil($total_records / $limit);

// Fetch enrollments
$sql = "SELECT e.*, s.student_id AS std_code, s.full_name AS student_name,
               cl.class_name, co.name AS course_name, d.name AS department_name, t.full_name AS teacher_name
        FROM enrollments e
        JOIN students s ON e.student_id = s.id
        JOIN classes cl ON e.class_id = cl.id
        JOIN courses co ON cl.course_id = co.id
        JOIN departments d ON co.department_id = d.id
        LEFT JOIN teachers t ON cl.teacher_id = t.id
        WHERE {$where_sql}
        ORDER BY e.id DESC
        LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $sql);
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$enrollments = [];
while ($row = mysqli_fetch_assoc($res)) {
    // Fetch total paid for this enrollment
    $stmt_p = mysqli_prepare($conn, "SELECT COALESCE(SUM(amount), 0) AS total_paid FROM fee_payments WHERE enrollment_id = ? AND status = 'active'");
    mysqli_stmt_bind_param($stmt_p, "i", $row['id']);
    mysqli_stmt_execute($stmt_p);
    $paid_row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_p));
    $row['total_paid'] = (float)$paid_row['total_paid'];
    $row['remaining'] = max(0.00, (float)$row['net_fee'] - $row['total_paid']);
    mysqli_stmt_close($stmt_p);

    $enrollments[] = $row;
}
mysqli_stmt_close($stmt);

// Fetch classes for filter
$classes_list = [];
$c_res = mysqli_query($conn, "SELECT cl.id, cl.class_name, co.name AS course_name FROM classes cl JOIN courses co ON cl.course_id = co.id WHERE cl.status = 'active' ORDER BY cl.class_name ASC");
while ($c = mysqli_fetch_assoc($c_res)) {
    $classes_list[] = $c;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0">Student Course Enrollments</h2>
        <span class="text-muted small">Connect students to active classes, set course base fees, and apply discounts</span>
    </div>
    <?php if (has_permission('enrollments_add')): ?>
        <a href="add.php" class="btn btn-primary"><i class="bi bi-journal-plus me-1"></i>New Course Enrollment</a>
    <?php endif; ?>
</div>

<!-- Search & Filters -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by Student ID, student name, or course..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="class_id" class="form-select">
                    <option value="0">All Classes</option>
                    <?php foreach ($classes_list as $cl): ?>
                        <option value="<?= $cl['id'] ?>" <?= $class_filter === $cl['id'] ? 'selected' : '' ?>><?= e($cl['class_name'] . ' (' . $cl['course_name'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="dropped" <?= $status_filter === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Filter</button>
                <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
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
                        <th class="ps-4">Student</th>
                        <th>Course & Department</th>
                        <th>Class Group</th>
                        <th>Enrollment Date</th>
                        <th>Agreed Net Fee</th>
                        <th>Paid Amount</th>
                        <th>Remaining Due</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($enrollments)): ?>
                        <?php foreach ($enrollments as $en): ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="fw-bold text-dark d-block"><?= e($en['student_name']) ?></span>
                                    <span class="badge bg-light text-primary border"><?= e($en['std_code']) ?></span>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark d-block"><?= e($en['course_name']) ?></span>
                                    <small class="text-muted"><?= e($en['department_name']) ?></small>
                                </td>
                                <td>
                                    <span class="fw-semibold text-primary d-block"><?= e($en['class_name']) ?></span>
                                    <small class="text-muted"><?= e($en['teacher_name'] ?: 'Unassigned') ?></small>
                                </td>
                                <td class="text-muted"><?= format_date($en['enrollment_date']) ?></td>
                                <td class="fw-bold"><?= format_money($en['net_fee']) ?></td>
                                <td class="fw-bold text-success"><?= format_money($en['total_paid']) ?></td>
                                <td class="fw-bold text-danger"><?= format_money($en['remaining']) ?></td>
                                <td>
                                    <?php if ($en['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php elseif ($en['status'] === 'completed'): ?>
                                        <span class="badge bg-info-subtle text-info border">Completed</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border">Dropped</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if (has_permission('fees_view')): ?>
                                            <a href="../finance/fees/view.php?id=<?= $en['id'] ?>" class="btn btn-outline-info" title="Fee Statement"><i class="bi bi-wallet2"></i></a>
                                        <?php endif; ?>
                                        <?php if (has_permission('enrollments_edit')): ?>
                                            <a href="edit.php?id=<?= $en['id'] ?>" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <?php endif; ?>
                                        <?php if (has_permission('enrollments_delete')): ?>
                                            <a href="delete.php?id=<?= $en['id'] ?>" class="btn btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">No student course enrollments found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($total_pages > 1): ?>
        <div class="card-footer bg-white py-3">
            <nav aria-label="Page navigation">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&class_id=<?= $class_filter ?>&status=<?= urlencode($status_filter) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
