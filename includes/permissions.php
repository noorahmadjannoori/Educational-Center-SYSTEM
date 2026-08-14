<?php
/**
 * Educational Center Management System
 * Centralized Role & Permission Configuration
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Centralized Boolean Permission Map for Non-Admin Roles
// Admin has complete full-access override by default (defined in has_permission helper)
$ROLE_PERMISSIONS = [
    'teacher' => [
        // Dashboard
        'dashboard_view' => true,

        // Students & Academics
        'students_view' => true,
        'students_profile' => true,
        'students_files' => true,
        'students_add' => false,
        'students_edit' => false,
        'students_delete' => false,
        'students_status' => false,

        'teachers_view' => false,
        'teachers_add' => false,
        'teachers_edit' => false,
        'teachers_delete' => false,
        'teachers_profile' => false,
        'teachers_status' => false,

        'employees_view' => false,
        'employees_add' => false,
        'employees_edit' => false,
        'employees_delete' => false,
        'employees_profile' => false,
        'employees_status' => false,

        'departments_view' => true,
        'departments_add' => false,
        'departments_edit' => false,
        'departments_delete' => false,

        'courses_view' => true,
        'courses_add' => false,
        'courses_edit' => false,
        'courses_delete' => false,

        'classes_view' => true,
        'classes_add' => false,
        'classes_edit' => false,
        'classes_delete' => false,

        'enrollments_view' => true,
        'enrollments_add' => false,
        'enrollments_edit' => false,
        'enrollments_delete' => false,

        // Attendance
        'attendance_view' => true,
        'attendance_add' => true,
        'attendance_edit' => true,
        'attendance_delete' => false,
        'attendance_report' => true,

        // Assessments & Results
        'assessments_view' => true,
        'assessments_add' => true,
        'assessments_edit' => true,
        'assessments_delete' => false,

        'results_view' => true,
        'results_add' => true,
        'results_edit' => true,
        'results_delete' => false,
        'results_publish' => false,

        // Finance
        'fees_view' => false,
        'fees_add' => false,
        'fees_edit' => false,
        'fees_delete' => false,
        'fees_print_receipt' => false,
        'fees_report' => false,

        'teacher_salary_view' => true, // Can view their own salaries
        'teacher_salary_add' => false,
        'teacher_salary_edit' => false,
        'teacher_salary_delete' => false,
        'teacher_salary_report' => false,

        'employee_salary_view' => false,
        'employee_salary_add' => false,
        'employee_salary_edit' => false,
        'employee_salary_delete' => false,
        'employee_salary_report' => false,

        'income_view' => false,
        'income_add' => false,
        'income_edit' => false,
        'income_delete' => false,

        'expenses_view' => false,
        'expenses_add' => false,
        'expenses_edit' => false,
        'expenses_delete' => false,

        'cashbook_view' => false,
        'cashbook_report' => false,
        'cashbook_print' => false,

        // Reports
        'reports_daily' => false,
        'reports_monthly' => false,
        'reports_student' => true,
        'reports_attendance' => true,
        'reports_fee' => false,
        'reports_salary' => false,
        'reports_profit_loss' => false,

        // System
        'users_view' => false,
        'users_add' => false,
        'users_edit' => false,
        'users_delete' => false,
        'users_reset_password' => false,
        'users_status' => false,

        'backup_view' => false,
        'backup_create' => false,
        'backup_download' => false,
        'backup_restore' => false,
        'backup_delete' => false,

        'settings_view' => false,
        'settings_edit' => false,

        'files_view' => true,
        'files_upload' => true,
        'files_delete' => false,
        'files_download' => true,
    ],
    'student' => [
        // Dashboard
        'dashboard_view' => true,

        // Students & Academics (Only scoped to self)
        'students_view' => true,
        'students_profile' => true,
        'students_files' => true,
        'students_add' => false,
        'students_edit' => false,
        'students_delete' => false,
        'students_status' => false,

        'teachers_view' => false,
        'teachers_add' => false,
        'teachers_edit' => false,
        'teachers_delete' => false,
        'teachers_profile' => false,
        'teachers_status' => false,

        'employees_view' => false,
        'employees_add' => false,
        'employees_edit' => false,
        'employees_delete' => false,
        'employees_profile' => false,
        'employees_status' => false,

        'departments_view' => false,
        'departments_add' => false,
        'departments_edit' => false,
        'departments_delete' => false,

        'courses_view' => true,
        'courses_add' => false,
        'courses_edit' => false,
        'courses_delete' => false,

        'classes_view' => true,
        'classes_add' => false,
        'classes_edit' => false,
        'classes_delete' => false,

        'enrollments_view' => true,
        'enrollments_add' => false,
        'enrollments_edit' => false,
        'enrollments_delete' => false,

        // Attendance
        'attendance_view' => true,
        'attendance_add' => false,
        'attendance_edit' => false,
        'attendance_delete' => false,
        'attendance_report' => false,

        // Assessments & Results
        'assessments_view' => false,
        'assessments_add' => false,
        'assessments_edit' => false,
        'assessments_delete' => false,

        'results_view' => true,
        'results_add' => false,
        'results_edit' => false,
        'results_delete' => false,
        'results_publish' => false,

        // Finance
        'fees_view' => true,
        'fees_add' => false,
        'fees_edit' => false,
        'fees_delete' => false,
        'fees_print_receipt' => true,
        'fees_report' => false,

        'teacher_salary_view' => false,
        'teacher_salary_add' => false,
        'teacher_salary_edit' => false,
        'teacher_salary_delete' => false,
        'teacher_salary_report' => false,

        'employee_salary_view' => false,
        'employee_salary_add' => false,
        'employee_salary_edit' => false,
        'employee_salary_delete' => false,
        'employee_salary_report' => false,

        'income_view' => false,
        'income_add' => false,
        'income_edit' => false,
        'income_delete' => false,

        'expenses_view' => false,
        'expenses_add' => false,
        'expenses_edit' => false,
        'expenses_delete' => false,

        'cashbook_view' => false,
        'cashbook_report' => false,
        'cashbook_print' => false,

        // Reports
        'reports_daily' => false,
        'reports_monthly' => false,
        'reports_student' => false,
        'reports_attendance' => false,
        'reports_fee' => false,
        'reports_salary' => false,
        'reports_profit_loss' => false,

        // System
        'users_view' => false,
        'users_add' => false,
        'users_edit' => false,
        'users_delete' => false,
        'users_reset_password' => false,
        'users_status' => false,

        'backup_view' => false,
        'backup_create' => false,
        'backup_download' => false,
        'backup_restore' => false,
        'backup_delete' => false,

        'settings_view' => false,
        'settings_edit' => false,

        'files_view' => true,
        'files_upload' => false,
        'files_delete' => false,
        'files_download' => true,
    ]
];

// 2. Permission Check Helpers
if (!function_exists('has_permission')) {
    /**
     * Checks if the currently logged-in user possesses a permission.
     * Admin role has automatic true override for all system permissions.
     */
    function has_permission($permission) {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
            return false;
        }

        $role = $_SESSION['role'];

        // Admin Override - Admin gets full access (true) for every permission by default
        if ($role === 'admin') {
            return true;
        }

        global $ROLE_PERMISSIONS;
        if (isset($ROLE_PERMISSIONS[$role][$permission])) {
            return $ROLE_PERMISSIONS[$role][$permission] === true;
        }

        return false;
    }
}

if (!function_exists('require_permission')) {
    /**
     * Enforces permission; redirects unauthorized users to a 403 Access Denied page.
     */
    function require_permission($permission) {
        if (!has_permission($permission)) {
            // If the request was made via AJAX, return an HTTP 403 status code
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
                header('HTTP/1.1 403 Forbidden');
                exit(json_encode(['error' => 'Access denied. You do not have permission to perform this action.']));
            }

            // Redirect to 403 Access Denied page
            // Find base URL or relative path to 403.php in root directory
            $base_dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            // Depending on directory depth, redirect correctly to root's 403.php
            // We can determine root directory easily by checking existence or relative depth
            // But a simple header redirect to APP_URL . "/403.php" is perfect!
            if (defined('APP_URL')) {
                header("Location: " . APP_URL . "/403.php");
            } else {
                header("Location: /403.php");
            }
            exit;
        }
    }
}
