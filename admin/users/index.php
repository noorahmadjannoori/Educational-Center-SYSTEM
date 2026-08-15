<?php
/**
 * Educational Center Management System
 * Users Management Directory
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('users_view');

$search = trim($_GET['search'] ?? '');
$role = trim($_GET['role'] ?? '');
$status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where_clauses[] = "(u.username LIKE ? OR t.full_name LIKE ? OR s.full_name LIKE ?)";
    $s_param = "%{$search}%";
    $params[] = $s_param;
    $params[] = $s_param;
    $params[] = $s_param;
    $types .= "sss";
}

if ($role !== '') {
    $where_clauses[] = "u.role = ?";
    $params[] = $role;
    $types .= "s";
}

if ($status !== '') {
    $where_clauses[] = "u.status = ?";
    $params[] = $status;
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

// Count total
$count_sql = "SELECT COUNT(*) AS total
              FROM users u
              LEFT JOIN teachers t ON u.teacher_id = t.id
              LEFT JOIN students s ON u.student_id = s.id
              WHERE {$where_sql}";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$total_records = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$total_pages = ceil($total_records / $limit);

// Fetch users
$sql = "SELECT u.*,
               COALESCE(t.full_name, s.full_name, 'System Administrator') AS person_name,
               COALESCE(t.teacher_id, s.student_id, '-') AS person_code
        FROM users u
        LEFT JOIN teachers t ON u.teacher_id = t.id
        LEFT JOIN students s ON u.student_id = s.id
        WHERE {$where_sql}
        ORDER BY u.id ASC
        LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $sql);
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$users = [];
while ($row = mysqli_fetch_assoc($res)) {
    $users[] = $row;
}
mysqli_stmt_close($stmt);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0">System User Accounts Management</h2>
        <span class="text-muted small">Manage authentication credentials for Administrators, Faculty, and Students</span>
    </div>
    <?php if (has_permission('users_add')): ?>
        <a href="add.php" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add New User Account</a>
    <?php endif; ?>
</div>

<!-- Search & Filter -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by username or person name..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="role" class="form-select">
                    <option value="">All Roles</option>
                    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                    <option value="teacher" <?= $role === 'teacher' ? 'selected' : '' ?>>Teacher</option>
                    <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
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
                        <th class="ps-4">Username</th>
                        <th>Associated Person</th>
                        <th>Code / ID</th>
                        <th>Access Role</th>
                        <th>Account Status</th>
                        <th>Last Login</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)): ?>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?= e($u['username']) ?></td>
                                <td class="fw-semibold text-dark"><?= e($u['person_name']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($u['person_code']) ?></span></td>
                                <td>
                                    <?php if ($u['role'] === 'admin'): ?>
                                        <span class="badge bg-danger">ADMIN</span>
                                    <?php elseif ($u['role'] === 'teacher'): ?>
                                        <span class="badge bg-primary">TEACHER</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">STUDENT</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($u['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted"><?= $u['last_login'] ? format_date($u['last_login']) : 'Never' ?></td>
                                <td class="pe-4 text-end">
                                    <div class="btn-group btn-group-sm">
                                        <?php if (has_permission('users_edit')): ?>
                                            <a href="edit.php?id=<?= $u['id'] ?>" class="btn btn-outline-secondary" title="Edit Account"><i class="bi bi-pencil"></i></a>
                                            <a href="reset_password.php?id=<?= $u['id'] ?>" class="btn btn-outline-warning" title="Reset Password"><i class="bi bi-key"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No user accounts found matching query.</td>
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
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= urlencode($role) ?>&status=<?= urlencode($status) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
