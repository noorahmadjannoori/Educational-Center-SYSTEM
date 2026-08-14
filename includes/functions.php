<?php
/**
 * Educational Center Management System
 * General Utility Helpers
 */

require_once __DIR__ . '/db.php';

/**
 * XSS Protection: Escapes output for safe display in HTML.
 */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Safe redirect helper.
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Sets a session-based flash message.
 */
function set_flash_message($type, $message) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type' => $type, // success, danger, warning, info
        'message' => $message
    ];
}

/**
 * Alias wrapper for set_flash_message
 */
function set_flash($message, $type = 'success') {
    set_flash_message($type, $message);
}

/**
 * Gets the current flash message and unsets it.
 */
function get_flash() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Displays flash message if present, and clears it.
 */
function display_flash_message() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);

        $class = 'info';
        if ($flash['type'] === 'success') $class = 'success';
        if ($flash['type'] === 'danger') $class = 'danger';
        if ($flash['type'] === 'warning') $class = 'warning';

        echo '<div class="alert alert-' . $class . ' alert-dismissible fade show" role="alert">';
        echo htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8');
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
        echo '</div>';
    }
}

/**
 * Centralized audit logger.
 */
function log_audit_action($action, $module, $record_id, $description) {
    global $conn;
    $user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';

    $stmt = mysqli_prepare($conn, "INSERT INTO `audit_logs` (`user_id`, `action`, `module`, `record_id`, `description`, `ip_address`) VALUES (?, ?, ?, ?, ?, ?)");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ississ", $user_id, $action, $module, $record_id, $description, $ip_address);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/**
 * Currency formatter.
 */
function format_money($amount) {
    return number_format((float)$amount, 2) . ' ' . CURRENCY;
}

/**
 * Date formatter.
 */
function format_date($date) {
    if (empty($date)) return '-';
    return date('Y-m-d', strtotime($date));
}

/**
 * Sequence Padded Business ID Generator (e.g. STD-01, TCH-01, EMP-01)
 * Safely lock/transaction-friendly or selects the max.
 */
function generate_sequential_id($prefix, $table, $column) {
    global $conn;

    // Whitelist check for safety since we are embedding table/column names in query
    $allowed_tables = ['students', 'teachers', 'employees'];
    $allowed_columns = ['student_id', 'teacher_id', 'employee_id'];

    if (!in_array($table, $allowed_tables) || !in_array($column, $allowed_columns)) {
        return false;
    }

    // Select the maximum ID by ordering descending or parsing the digits
    $sql = "SELECT `$column` FROM `$table` ORDER BY `id` DESC LIMIT 1";
    $query = mysqli_query($conn, $sql);

    $next_num = 1;
    if ($query && $row = mysqli_fetch_assoc($query)) {
        $last_id = $row[$column];
        // Strip the prefix
        $num_part = str_replace($prefix, '', $last_id);
        if (is_numeric($num_part)) {
            $next_num = (int)$num_part + 1;
        }
    }

    // Left zero pad to two digits minimum
    $padded_num = str_pad($next_num, 2, '0', STR_PAD_LEFT);
    return $prefix . $padded_num;
}

/**
 * Unique Receipt Number Generator (e.g. REC-000001, SAL-REC-000001)
 */
function generate_receipt_number($prefix, $table) {
    global $conn;

    $allowed_tables = ['fee_payments', 'teacher_salary_payments', 'employee_salary_payments'];
    if (!in_array($table, $allowed_tables)) {
        return false;
    }

    $sql = "SELECT `receipt_number` FROM `$table` ORDER BY `id` DESC LIMIT 1";
    $query = mysqli_query($conn, $sql);

    $next_num = 1;
    if ($query && $row = mysqli_fetch_assoc($query)) {
        $last_id = $row['receipt_number'];
        $num_part = str_replace($prefix, '', $last_id);
        if (is_numeric($num_part)) {
            $next_num = (int)$num_part + 1;
        }
    }

    $padded_num = str_pad($next_num, 6, '0', STR_PAD_LEFT);
    return $prefix . $padded_num;
}
