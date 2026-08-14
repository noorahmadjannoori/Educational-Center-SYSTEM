<?php
/**
 * Educational Center Management System
 * Teacher Portal Dashboard - Home
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
if (current_user_role() !== 'teacher') {
    redirect(APP_URL . '/index.php');
}

$teacher_id = current_teacher_id();
if (!$teacher_id) {
    echo "<h1>Error</h1><p>Your user account is not correctly linked with a Teacher profile. Please contact the administrator.</p>";
    exit;
}

// Fetch assigned classes
$assigned_classes = [];
$stmt = mysqli_prepare($conn, "SELECT c.*, co.name AS course_name,
                                      (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = c.id AND e.status = 'active') AS student_count
                               FROM classes c
                               JOIN courses co ON c.course_id = co.id
                               WHERE c.teacher_id = ? AND c.status = 'active'");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $teacher_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $assigned_classes[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Counts for assigned classes
$total_classes = count($assigned_classes);
$total_students = 0;
foreach ($assigned_classes as $cl) {
    $total_students += (int)$cl['student_count'];
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h2 mb-1">Teacher Portal Dashboard</h1>
    <p class="text-muted small mb-0">Assigned classes, students, exams, and attendance management.</p>
</div>

<!-- Stats widgets -->
<div class="row g-3 mb-4">
    <div class="col-md-6 col-sm-6">
        <div class="card card-summary shadow-sm p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-primary-subtle text-primary rounded-3 p-3 me-3">
                    <i class="bi bi-calendar3" style="font-size: 1.8rem;"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">My Active Classes</span>
                    <h2 class="mb-0 fw-bold"><?= $total_classes ?></h2>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-sm-6">
        <div class="card card-summary shadow-sm p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-success-subtle text-success rounded-3 p-3 me-3">
                    <i class="bi bi-people" style="font-size: 1.8rem;"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Total Students Enrolled</span>
                    <h2 class="mb-0 fw-bold"><?= $total_students ?></h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Assigned Classes list -->
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-list-check me-1"></i>My Assigned Active Classes</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Class</th>
                                <th>Schedule / Time</th>
                                <th>Room</th>
                                <th>Students Enrolled</th>
                                <th class="pe-4">Quick Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($assigned_classes)): ?>
                                <?php foreach ($assigned_classes as $cl): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark"><?= e($cl['class_name']) ?></div>
                                            <span class="text-muted small"><?= e($cl['course_name']) ?></span>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= e($cl['days']) ?></div>
                                            <div class="small text-muted"><?= e($cl['time']) ?></div>
                                        </td>
                                        <td><span class="small font-monospace"><?= e($cl['room']) ?></span></td>
                                        <td class="fw-semibold text-primary"><?= (int)$cl['student_count'] ?> active</td>
                                        <td class="pe-4">
                                            <div class="d-flex gap-2">
                                                <!-- Record Attendance Shortcut -->
                                                <?php if (has_permission('attendance_add')): ?>
                                                    <a href="<?= APP_URL ?>/admin/attendance/take.php?class_id=<?= $cl['id'] ?>" class="btn btn-sm btn-success py-1 px-2" title="Mark Attendance">
                                                        <i class="bi bi-calendar-check me-1"></i>Mark
                                                    </a>
                                                <?php endif; ?>
                                                <!-- Assessments Dashboard Shortcut -->
                                                <?php if (has_permission('assessments_view')): ?>
                                                    <a href="<?= APP_URL ?>/admin/assessments/index.php?class_id=<?= $cl['id'] ?>" class="btn btn-sm btn-outline-primary py-1 px-2" title="View Class Evaluation results">
                                                        <i class="bi bi-journal-check me-1"></i>Exams
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted small">No active teaching classes are currently assigned to your profile.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Shortcuts Panel -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-link-45deg me-1"></i>Teacher Portals Portal</div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <?php if (has_permission('attendance_view')): ?>
                        <a href="<?= APP_URL ?>/admin/attendance/index.php" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-calendar-check me-2 text-primary"></i>Check Class Attendance</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    <?php endif; ?>
                    <?php if (has_permission('assessments_add')): ?>
                        <a href="<?= APP_URL ?>/admin/assessments/add.php" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-plus-circle me-2 text-success"></i>Create New Exam/Quiz</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    <?php endif; ?>
                    <?php if (has_permission('results_view')): ?>
                        <a href="<?= APP_URL ?>/admin/assessments/index.php" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-award me-2 text-info"></i>Manage Grades & Marks</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    <?php endif; ?>
                    <a href="<?= APP_URL ?>/admin/teachers/view.php?id=<?= $teacher_id ?>" class="list-group-item list-group-item-action py-3 d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-person-badge me-2 text-warning"></i>My Personal Profile</span>
                        <i class="bi bi-chevron-right text-muted small"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
