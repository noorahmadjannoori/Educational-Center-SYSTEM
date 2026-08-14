<?php
/**
 * Educational Center Management System
 * Centralized Academic Reports
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('reports_student'); // Uses basic reports viewing permission

$report_type = $_GET['type'] ?? 'student_directory'; // student_directory, classes_list, courses_catalog, enrollments_register
$class_id = (int)($_GET['class_id'] ?? 0);
$status = $_GET['status'] ?? '';
$gender = $_GET['gender'] ?? '';

// Fetch active classes for filtering
$classes = [];
$res_cl = mysqli_query($conn, "SELECT c.id, c.class_name, co.name AS course_name FROM classes c JOIN courses co ON c.course_id = co.id WHERE c.status = 'active' ORDER BY c.class_name ASC");
while ($row = mysqli_fetch_assoc($res_cl)) {
    $classes[] = $row;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center print-hide">
    <h2 class="h3 mb-0">Central Academic Reports</h2>
    <button onclick="window.print()" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i>Print Report</button>
</div>

<!-- Print Only Header -->
<div class="print-only text-center mb-4">
    <h1 class="h2 fw-bold mb-1">Educational Center Management System</h1>
    <h3 class="h4 text-muted mb-2">Centralized Academic Reports - <?= ucfirst(str_replace('_', ' ', $report_type)) ?></h3>
    <hr>
</div>

<!-- Tabs for Report Categories -->
<ul class="nav nav-tabs mb-4 print-hide">
    <li class="nav-item">
        <a class="nav-link <?= $report_type === 'student_directory' ? 'active fw-bold' : '' ?>" href="?type=student_directory">Student Directory</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $report_type === 'classes_list' ? 'active fw-bold' : '' ?>" href="?type=classes_list">Classes Listing</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $report_type === 'courses_catalog' ? 'active fw-bold' : '' ?>" href="?type=courses_catalog">Courses Catalog</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $report_type === 'enrollments_register' ? 'active fw-bold' : '' ?>" href="?type=enrollments_register">Enrollments Register</a>
    </li>
</ul>

<!-- Filter Form (Context-sensitive) -->
<div class="card mb-4 print-hide">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="type" value="<?= e($report_type) ?>">

            <?php if ($report_type === 'student_directory'): ?>
                <div class="col-md-4">
                    <label class="form-label small">Filter Class</label>
                    <select name="class_id" class="form-select">
                        <option value="">-- All Classes --</option>
                        <?php foreach ($classes as $cl): ?>
                            <option value="<?= $cl['id'] ?>" <?= $class_id === $cl['id'] ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Student Status</label>
                    <select name="status" class="form-select">
                        <option value="">-- All Statuses --</option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="dropped" <?= $status === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="">-- All --</option>
                        <option value="male" <?= $gender === 'male' ? 'selected' : '' ?>>Male</option>
                        <option value="female" <?= $gender === 'female' ? 'selected' : '' ?>>Female</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter Report</button>
                </div>
            <?php elseif ($report_type === 'enrollments_register'): ?>
                <div class="col-md-5">
                    <label class="form-label small">Class</label>
                    <select name="class_id" class="form-select">
                        <option value="">-- All Classes --</option>
                        <?php foreach ($classes as $cl): ?>
                            <option value="<?= $cl['id'] ?>" <?= $class_id === $cl['id'] ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label small">Enrollment Status</label>
                    <select name="status" class="form-select">
                        <option value="">-- All --</option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="dropped" <?= $status === 'dropped' ? 'selected' : '' ?>>Dropped</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Filter Report</button>
                </div>
            <?php else: ?>
                <div class="col-12 text-muted small">
                    <i class="bi bi-info-circle me-1"></i>Filters are not applicable for this catalog style sheet. View, sort, or print full reports directly.
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Report Content Lists -->
<?php if ($report_type === 'student_directory'): ?>
    <?php
    $where_clauses = ["1=1"];
    $params = [];
    $types = "";

    if ($class_id > 0) {
        $where_clauses[] = "s.id IN (SELECT student_id FROM enrollments WHERE class_id = ?)";
        $params[] = $class_id;
        $types .= "i";
    }
    if ($status !== '') {
        $where_clauses[] = "s.status = ?";
        $params[] = $status;
        $types .= "s";
    }
    if ($gender !== '') {
        $where_clauses[] = "s.gender = ?";
        $params[] = $gender;
        $types .= "s";
    }

    $where_str = implode(" AND ", $where_clauses);
    $std_query = "SELECT * FROM students s WHERE $where_str ORDER BY s.student_id ASC";

    $students = [];
    $stmt = mysqli_prepare($conn, $std_query);
    if ($stmt) {
        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $students[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    ?>
    <div class="card">
        <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-people me-2 text-primary"></i>Student Directories</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Father Name</th>
                            <th>Gender</th>
                            <th>Phone</th>
                            <th>Registration Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($students)): ?>
                            <?php foreach ($students as $row): ?>
                                <tr>
                                    <td class="text-primary fw-bold"><?= e($row['student_id']) ?></td>
                                    <td class="fw-semibold text-dark"><?= e($row['full_name']) ?></td>
                                    <td><?= e($row['father_name']) ?></td>
                                    <td class="text-capitalize small"><?= e($row['gender']) ?></td>
                                    <td><?= e($row['phone'] ?: '-') ?></td>
                                    <td class="small"><?= format_date($row['registration_date']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $row['status'] === 'active' ? 'success' : ($row['status'] === 'completed' ? 'primary' : 'danger') ?>">
                                            <?= ucfirst(e($row['status'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No student records found matching filter constraints.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'classes_list'): ?>
    <?php
    $classes_list = [];
    $res = mysqli_query($conn, "SELECT c.*, co.name AS course_name, t.full_name AS teacher_name,
                                      (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = c.id AND e.status='active') AS enroll_count
                               FROM classes c
                               JOIN courses co ON c.course_id = co.id
                               LEFT JOIN teachers t ON c.teacher_id = t.id
                               ORDER BY c.class_name ASC");
    while ($row = mysqli_fetch_assoc($res)) {
        $classes_list[] = $row;
    }
    ?>
    <div class="card">
        <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-calendar3 me-2 text-primary"></i>Classes Overview</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Class Name</th>
                            <th>Course Name</th>
                            <th>Teacher Assigned</th>
                            <th>Schedule Days</th>
                            <th>Time</th>
                            <th>Enrolled Students</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($classes_list)): ?>
                            <?php foreach ($classes_list as $row): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?= e($row['class_name']) ?></td>
                                    <td class="fw-semibold"><?= e($row['course_name']) ?></td>
                                    <td><?= e($row['teacher_name'] ?: 'None') ?></td>
                                    <td class="small fw-semibold"><?= e($row['days']) ?></td>
                                    <td class="small text-muted font-monospace"><?= e($row['time']) ?></td>
                                    <td class="fw-bold text-primary"><?= (int)$row['enroll_count'] ?> active</td>
                                    <td>
                                        <span class="badge text-capitalize bg-<?= $row['status'] === 'active' ? 'success' : ($row['status'] === 'completed' ? 'primary' : 'danger') ?>">
                                            <?= e($row['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No academic classes registered in catalog yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'courses_catalog'): ?>
    <?php
    $courses = [];
    $res = mysqli_query($conn, "SELECT co.*, d.name AS department_name,
                                      (SELECT COUNT(*) FROM classes c WHERE c.course_id = co.id) AS classes_count
                               FROM courses co
                               JOIN departments d ON co.department_id = d.id
                               ORDER BY co.name ASC");
    while ($row = mysqli_fetch_assoc($res)) {
        $courses[] = $row;
    }
    ?>
    <div class="card">
        <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-book me-2 text-primary"></i>Courses & Programs Catalog</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Course Name</th>
                            <th>Department</th>
                            <th>Duration</th>
                            <th>Standard Fee</th>
                            <th>Classes Generated</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($courses)): ?>
                            <?php foreach ($courses as $row): ?>
                                <tr>
                                    <td class="fw-bold text-dark"><?= e($row['name']) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= e($row['department_name']) ?></span></td>
                                    <td><?= e($row['duration']) ?></td>
                                    <td class="fw-bold text-primary"><?= format_money($row['fee']) ?></td>
                                    <td class="fw-semibold"><?= (int)$row['classes_count'] ?> classes</td>
                                    <td>
                                        <?php if ($row['status'] === 'active'): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">No active courses registered in catalog yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($report_type === 'enrollments_register'): ?>
    <?php
    $where_clauses = ["1=1"];
    $params = [];
    $types = "";

    if ($class_id > 0) {
        $where_clauses[] = "e.class_id = ?";
        $params[] = $class_id;
        $types .= "i";
    }
    if ($status !== '') {
        $where_clauses[] = "e.status = ?";
        $params[] = $status;
        $types .= "s";
    }

    $where_str = implode(" AND ", $where_clauses);
    $en_query = "SELECT e.*, s.student_id AS std_id, s.full_name AS student_name, c.class_name, co.name AS course_name
                 FROM enrollments e
                 JOIN students s ON e.student_id = s.id
                 JOIN classes c ON e.class_id = c.id
                 JOIN courses co ON c.course_id = co.id
                 WHERE $where_str
                 ORDER BY e.id DESC";

    $enrolls = [];
    $stmt = mysqli_prepare($conn, $en_query);
    if ($stmt) {
        if (!empty($params)) {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $enrolls[] = $row;
        }
        mysqli_stmt_close($stmt);
    }
    ?>
    <div class="card">
        <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-journal-album me-2 text-primary"></i>Enrollments Register</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Student Name</th>
                            <th>Class (Course)</th>
                            <th>Enrollment Date</th>
                            <th>Original Fee</th>
                            <th>Net Fee</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($enrolls)): ?>
                            <?php foreach ($enrolls as $row): ?>
                                <tr>
                                    <td class="text-primary fw-bold"><?= e($row['std_id']) ?></td>
                                    <td class="fw-bold text-dark"><?= e($row['student_name']) ?></td>
                                    <td>
                                        <div class="fw-semibold"><?= e($row['class_name']) ?></div>
                                        <span class="small text-muted"><?= e($row['course_name']) ?></span>
                                    </td>
                                    <td class="small"><?= format_date($row['enrollment_date']) ?></td>
                                    <td><?= format_money($row['original_fee']) ?></td>
                                    <td class="fw-bold text-primary"><?= format_money($row['net_fee']) ?></td>
                                    <td>
                                        <span class="badge text-capitalize bg-<?= $row['status'] === 'active' ? 'success' : ($row['status'] === 'completed' ? 'primary' : 'danger') ?>">
                                            <?= e($row['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">No student enrollments found matching filter criteria.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Print Only Signatures -->
<div class="print-only mt-5 row pt-5">
    <div class="col-4 text-center">
        <div class="border-top pt-2 small">Prepared By (Admin)</div>
    </div>
    <div class="col-4"></div>
    <div class="col-4 text-center">
        <div class="border-top pt-2 small">Official Seal Signature</div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
