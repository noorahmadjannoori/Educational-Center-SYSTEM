<?php
/**
 * Educational Center Management System
 * Global Sidebar Component (Responsive navigation links with permission filtering)
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/permissions.php';
?>

<div class="bg-dark text-white border-end border-secondary print-hide" id="sidebar-wrapper" style="min-width: 260px; max-width: 260px; transition: all 0.3s ease;">
    <div class="list-group list-group-flush p-2">
        <!-- Dashboard Link -->
        <a href="<?= APP_URL ?>/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-3 rounded d-flex align-items-center gap-3">
            <i class="bi bi-speedometer2 text-primary fs-5"></i>
            <span>Dashboard</span>
        </a>

        <!-- Academic Structure (Admin / Teachers) -->
        <?php if (has_permission('departments_view') || has_permission('courses_view') || has_permission('classes_view')): ?>
            <div class="small text-uppercase text-muted fw-bold px-3 pt-3 pb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Academics</div>
        <?php endif; ?>

        <?php if (has_permission('departments_view')): ?>
            <a href="<?= APP_URL ?>/admin/departments/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-grid-fill text-muted small"></i>
                <span class="small">Departments</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('courses_view')): ?>
            <a href="<?= APP_URL ?>/admin/courses/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-book-half text-muted small"></i>
                <span class="small">Courses</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('classes_view')): ?>
            <a href="<?= APP_URL ?>/admin/classes/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-calendar3 text-muted small"></i>
                <span class="small">Classes</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('enrollments_view')): ?>
            <a href="<?= APP_URL ?>/admin/enrollments/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-journal-check text-muted small"></i>
                <span class="small">Enrollments</span>
            </a>
        <?php endif; ?>

        <!-- People Management -->
        <?php if (has_permission('students_view') || has_permission('teachers_view') || has_permission('employees_view')): ?>
            <div class="small text-uppercase text-muted fw-bold px-3 pt-3 pb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">People</div>
        <?php endif; ?>

        <?php if (has_permission('students_view')): ?>
            <a href="<?= APP_URL ?>/admin/students/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-people-fill text-muted small"></i>
                <span class="small">Students Directory</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('teachers_view')): ?>
            <a href="<?= APP_URL ?>/admin/teachers/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-person-video3 text-muted small"></i>
                <span class="small">Teachers Faculty</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('employees_view')): ?>
            <a href="<?= APP_URL ?>/admin/employees/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-briefcase-fill text-muted small"></i>
                <span class="small">General Employees</span>
            </a>
        <?php endif; ?>

        <!-- Evaluations & Evaluations -->
        <?php if (has_permission('attendance_view') || has_permission('assessments_view')): ?>
            <div class="small text-uppercase text-muted fw-bold px-3 pt-3 pb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Evaluations</div>
        <?php endif; ?>

        <?php if (has_permission('attendance_view')): ?>
            <a href="<?= APP_URL ?>/admin/attendance/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-calendar-check text-muted small"></i>
                <span class="small">Attendance ledger</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('assessments_view')): ?>
            <a href="<?= APP_URL ?>/admin/assessments/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-award-fill text-muted small"></i>
                <span class="small">Exams & Grades</span>
            </a>
        <?php endif; ?>

        <!-- Financial Operations (Admin Scoped) -->
        <?php if (has_permission('fees_view') || has_permission('salary_view') || has_permission('income_view') || has_permission('expenses_view')): ?>
            <div class="small text-uppercase text-muted fw-bold px-3 pt-3 pb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Finances & Cash</div>
        <?php endif; ?>

        <?php if (has_permission('fees_view')): ?>
            <a href="<?= APP_URL ?>/admin/finance/fees/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-wallet2 text-muted small"></i>
                <span class="small">Student Fees</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('salary_view')): ?>
            <a href="<?= APP_URL ?>/admin/finance/salaries/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-cash-stack text-muted small"></i>
                <span class="small">Salary Payroll</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('income_view')): ?>
            <a href="<?= APP_URL ?>/admin/finance/income/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-graph-up text-muted small"></i>
                <span class="small">Other Income</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('expenses_view')): ?>
            <a href="<?= APP_URL ?>/admin/finance/expenses/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-graph-down text-muted small"></i>
                <span class="small">Expenses</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('cashbook_view')): ?>
            <a href="<?= APP_URL ?>/admin/finance/cashbook.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-journal-richtext text-muted small"></i>
                <span class="small">Cash Book ledger</span>
            </a>
        <?php endif; ?>

        <?php if (has_permission('profit_loss_view')): ?>
            <a href="<?= APP_URL ?>/admin/finance/profit_loss.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-pie-chart text-muted small"></i>
                <span class="small">Profit & Loss</span>
            </a>
        <?php endif; ?>

        <!-- Centralized Reports -->
        <?php if (has_permission('reports_student') || has_permission('fees_view')): ?>
            <div class="small text-uppercase text-muted fw-bold px-3 pt-3 pb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">Reports</div>

            <?php if (has_permission('reports_student')): ?>
                <a href="<?= APP_URL ?>/admin/reports/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                    <i class="bi bi-file-earmark-bar-graph text-muted small"></i>
                    <span class="small">Academic Reports</span>
                </a>
            <?php endif; ?>

            <?php if (has_permission('fees_view')): ?>
                <a href="<?= APP_URL ?>/admin/finance/reports.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                    <i class="bi bi-file-earmark-spreadsheet text-muted small"></i>
                    <span class="small">Financial Reports</span>
                </a>
            <?php endif; ?>
        <?php endif; ?>

        <!-- System Administration -->
        <?php if (has_permission('backup_view')): ?>
            <div class="small text-uppercase text-muted fw-bold px-3 pt-3 pb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">System</div>

            <a href="<?= APP_URL ?>/admin/backup/index.php" class="list-group-item list-group-item-action bg-dark text-white border-0 py-2.5 rounded d-flex align-items-center gap-3">
                <i class="bi bi-cloud-check-fill text-muted small"></i>
                <span class="small">Backup & Restore</span>
            </a>
        <?php endif; ?>
    </div>
</div>
