<?php
/**
 * Educational Center Management System
 * Authentication Helpers
 */

require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Checks if a user is currently logged in.
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Enforces authentication. If not logged in, redirects to login.php.
 * Also handles session timeout checks based on inactivity.
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: " . APP_URL . "/login.php");
        exit;
    }

    // Session Timeout check based on inactivity
    if (isset($_SESSION['last_activity'])) {
        $inactivity = time() - $_SESSION['last_activity'];
        if ($inactivity > SESSION_TIMEOUT) {
            // Session expired! Clear session and redirect to login
            session_unset();
            session_destroy();
            session_start();
            $_SESSION['session_expired'] = true;
            header("Location: " . APP_URL . "/login.php?timeout=1");
            exit;
        }
    }

    // Update last activity timestamp
    $_SESSION['last_activity'] = time();
}

/**
 * Redirects logged-in users away from guest pages (like login.php)
 * to their respective dashboards.
 */
function redirect_logged_in() {
    if (is_logged_in()) {
        redirect_by_role();
    }
}

/**
 * Redirects the user to their appropriate role-based dashboard.
 */
function redirect_by_role() {
    $role = $_SESSION['role'] ?? '';
    if ($role === 'admin') {
        header("Location: " . APP_URL . "/admin/index.php");
    } elseif ($role === 'teacher') {
        header("Location: " . APP_URL . "/teacher/index.php");
    } elseif ($role === 'student') {
        header("Location: " . APP_URL . "/student/index.php");
    } else {
        header("Location: " . APP_URL . "/login.php");
    }
    exit;
}

/**
 * Returns current user's database ID.
 */
function current_user_id() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Returns current user's username.
 */
function current_username() {
    return $_SESSION['username'] ?? '';
}

/**
 * Returns current user's role.
 */
function current_user_role() {
    return $_SESSION['role'] ?? '';
}

/**
 * Returns current user's linked teacher_id if role is teacher.
 */
function current_teacher_id() {
    return $_SESSION['teacher_id'] ?? null;
}

/**
 * Returns current user's linked student_id if role is student.
 */
function current_student_id() {
    return $_SESSION['student_id'] ?? null;
}

/**
 * CSRF Protection: Generates a cryptographically secure token if not already exists.
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Alias for csrf_token
 */
function get_csrf_token() {
    return csrf_token();
}

/**
 * CSRF Protection: Validates the token provided in POST requests.
 */
function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * CSRF Protection: Outputs a hidden HTML input field containing the token.
 */
function csrf_field() {
    echo '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}
