<?php
/**
 * Educational Center Management System
 * Delete Assessment (Cascade deletes results safely)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('assessments_delete');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("HTTP/1.1 405 Method Not Allowed");
    exit("Method Not Allowed");
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash("CSRF verification failed.", "danger");
    redirect("index.php");
}

$id = (int)($_POST['id'] ?? 0);

// Verify class ownership for Teacher role
if (current_user_role() === 'teacher') {
    $teacher_id = current_teacher_id();
    $stmt_verify = mysqli_prepare($conn, "SELECT id FROM classes WHERE id = (SELECT class_id FROM assessments WHERE id = ? LIMIT 1) AND teacher_id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_verify, "ii", $id, $teacher_id);
    mysqli_stmt_execute($stmt_verify);
    mysqli_stmt_store_result($stmt_verify);
    $owned = (mysqli_stmt_num_rows($stmt_verify) > 0);
    mysqli_stmt_close($stmt_verify);
    if (!$owned) {
        set_flash("Access Denied: You cannot delete assessments for classes not assigned to you.", "danger");
        redirect("index.php");
    }
}

// Fetch details for audit log
$stmt_fetch = mysqli_prepare($conn, "SELECT title FROM assessments WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt_fetch, "i", $id);
mysqli_stmt_execute($stmt_fetch);
$res = mysqli_stmt_get_result($stmt_fetch);
$row = mysqli_fetch_assoc($res);
$title = $row['title'] ?? '';
mysqli_stmt_close($stmt_fetch);

mysqli_begin_transaction($conn);
try {
    // Cascade delete `assessment_results`
    $stmt_res = mysqli_prepare($conn, "DELETE FROM assessment_results WHERE assessment_id = ?");
    mysqli_stmt_bind_param($stmt_res, "i", $id);
    mysqli_stmt_execute($stmt_res);
    mysqli_stmt_close($stmt_res);

    // Delete `assessments` row
    $stmt_del = mysqli_prepare($conn, "DELETE FROM assessments WHERE id = ?");
    mysqli_stmt_bind_param($stmt_del, "i", $id);
    mysqli_stmt_execute($stmt_del);
    mysqli_stmt_close($stmt_del);

    mysqli_commit($conn);
    log_audit("assessment_deleted", "assessments", $id, "Deleted assessment: " . $title . " along with graded student marks");
    set_flash("Assessment and associated student marks successfully deleted.", "success");

} catch (Exception $e) {
    mysqli_rollback($conn);
    set_flash("An error occurred while deleting the assessment: " . $e->getMessage(), "danger");
}

redirect("index.php");
