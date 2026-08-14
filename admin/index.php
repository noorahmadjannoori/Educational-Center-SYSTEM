<?php
/**
 * Educational Center Management System
 * Admin Dashboard - Home
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/lang.php';
require_once __DIR__ . '/../includes/functions.php';

require_login();
if (current_user_role() !== 'admin') {
    redirect(APP_URL . '/index.php');
}

// Fetch Count Statistics for Admin
$total_students = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) FROM `students` WHERE `status` = 'active'");
if ($res) {
    $row = mysqli_fetch_row($res);
    $total_students = $row[0];
}

$total_teachers = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) FROM `teachers` WHERE `status` = 'active'");
if ($res) {
    $row = mysqli_fetch_row($res);
    $total_teachers = $row[0];
}

$total_classes = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) FROM `classes` WHERE `status` = 'active'");
if ($res) {
    $row = mysqli_fetch_row($res);
    $total_classes = $row[0];
}

$total_courses = 0;
$res = mysqli_query($conn, "SELECT COUNT(*) FROM `courses` WHERE `status` = 'active'");
if ($res) {
    $row = mysqli_fetch_row($res);
    $total_courses = $row[0];
}

// Financial Cashbook stats
$total_income = 0.00;
$total_expense = 0.00;
$res = mysqli_query($conn, "SELECT SUM(income) AS total_in, SUM(expense) AS total_out FROM `financial_transactions`");
if ($res) {
    $row = mysqli_fetch_assoc($res);
    $total_income = (float)$row['total_in'];
    $total_expense = (float)$row['total_out'];
}
$running_cash_balance = $total_income - $total_expense;

require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-4">
    <h1 class="h2 mb-1">Welcome back, <?= e(current_username()) ?>!</h1>
    <p class="text-muted small mb-0">Educational Center System Management Dashboard Overview.</p>
</div>

<!-- Statistics Widgets Grid -->
<div class="row g-3 mb-4">
    <!-- Active Students -->
    <div class="col-xl-3 col-sm-6">
        <div class="card card-summary shadow-sm p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-primary-subtle text-primary rounded-3 p-3 me-3">
                    <i class="bi bi-people" style="font-size: 1.8rem;"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Active Students</span>
                    <h2 class="mb-0 fw-bold"><?= $total_students ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Teachers -->
    <div class="col-xl-3 col-sm-6">
        <div class="card card-summary shadow-sm p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-success-subtle text-success rounded-3 p-3 me-3">
                    <i class="bi bi-person-video3" style="font-size: 1.8rem;"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Active Teachers</span>
                    <h2 class="mb-0 fw-bold"><?= $total_teachers ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Classes -->
    <div class="col-xl-3 col-sm-6">
        <div class="card card-summary shadow-sm p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-info-subtle text-info rounded-3 p-3 me-3">
                    <i class="bi bi-calendar3" style="font-size: 1.8rem;"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Active Classes</span>
                    <h2 class="mb-0 fw-bold"><?= $total_classes ?></h2>
                </div>
            </div>
        </div>
    </div>

    <!-- Cash Balance -->
    <div class="col-xl-3 col-sm-6">
        <div class="card card-summary shadow-sm p-3 border border-success-subtle">
            <div class="d-flex align-items-center">
                <div class="icon-box bg-success-subtle text-success rounded-3 p-3 me-3">
                    <i class="bi bi-cash-coin" style="font-size: 1.8rem;"></i>
                </div>
                <div>
                    <span class="text-muted small d-block">Cash Book Balance</span>
                    <h3 class="mb-0 fw-bold text-success" style="font-size: 1.3rem;"><?= format_money($running_cash_balance) ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Quick Actions Panel -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white py-3 fw-bold text-dark"><i class="bi bi-lightning-charge me-1"></i>Administrative Quick Actions</div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-sm-6">
                        <a href="students/add.php" class="btn btn-outline-primary w-100 py-3 text-start px-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-person-plus me-2 text-primary fs-5"></i>Add Student</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <a href="teachers/add.php" class="btn btn-outline-primary w-100 py-3 text-start px-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-person-video3 me-2 text-success fs-5"></i>Add Teacher</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <a href="enrollments/add.php" class="btn btn-outline-primary w-100 py-3 text-start px-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-journal-plus me-2 text-info fs-5"></i>New Enrollment</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <a href="classes/add.php" class="btn btn-outline-primary w-100 py-3 text-start px-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-calendar-plus me-2 text-warning fs-5"></i>Create Class</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <a href="finance/fees/index.php" class="btn btn-outline-primary w-100 py-3 text-start px-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-cash-coin me-2 text-success fs-5"></i>Collect Student Fee</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    </div>
                    <div class="col-sm-6">
                        <a href="attendance/take.php" class="btn btn-outline-primary w-100 py-3 text-start px-3 d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-calendar-check me-2 text-danger fs-5"></i>Record Attendance</span>
                            <i class="bi bi-chevron-right text-muted small"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Active Courses overview -->
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white py-3 fw-bold text-dark d-flex justify-content-between align-items-center">
                <span><i class="bi bi-book me-1"></i>Active Courses & Programs</span>
                <span class="badge bg-secondary"><?= $total_courses ?> Courses</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Course Name</th>
                                <th>Duration</th>
                                <th class="pe-4">Default Fee</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $res_co = mysqli_query($conn, "SELECT name, duration, fee FROM `courses` WHERE `status` = 'active' ORDER BY `name` ASC LIMIT 5");
                            if (mysqli_num_rows($res_co) > 0):
                                while ($c_row = mysqli_fetch_assoc($res_co)):
                            ?>
                                <tr>
                                    <td class="ps-4 fw-semibold text-dark"><?= e($c_row['name']) ?></td>
                                    <td><?= e($c_row['duration']) ?></td>
                                    <td class="pe-4 fw-bold text-primary"><?= format_money($c_row['fee']) ?></td>
                                </tr>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <tr>
                                    <td colspan="3" class="text-center py-4 text-muted">No active courses registered yet.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
