<?php
/**
 * Educational Center Management System
 * Non-Teaching Staff Directory
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('employees_view');

$search = trim($_GET['search'] ?? '');
$status_filter = trim($_GET['status'] ?? '');
$gender_filter = trim($_GET['gender'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where_clauses[] = "(e.employee_id LIKE ? OR e.full_name LIKE ? OR e.position LIKE ? OR e.phone LIKE ?)";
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

if ($gender_filter !== '') {
    $where_clauses[] = "e.gender = ?";
    $params[] = $gender_filter;
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

// Count total
$count_sql = "SELECT COUNT(*) AS total FROM employees e WHERE {$where_sql}";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$total_records = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$total_pages = ceil($total_records / $limit);

// Fetch employees
$sql = "SELECT e.*
        FROM employees e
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
$employees = [];
while ($row = mysqli_fetch_assoc($res)) {
    $employees[] = $row;
}
mysqli_stmt_close($stmt);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0"><?= __('employees') ?> Directory</h2>
        <span class="text-muted small">Manage administrative, accounting, security, and support staff records</span>
    </div>
    <?php if (has_permission('employees_add')): ?>
        <a href="add.php" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add New Employee</a>
    <?php endif; ?>
</div>

<!-- Search & Filters -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by Employee ID, name, position, or phone..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $status_filter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="gender" class="form-select">
                    <option value="">All Genders</option>
                    <option value="male" <?= $gender_filter === 'male' ? 'selected' : '' ?>><?= __('male') ?></option>
                    <option value="female" <?= $gender_filter === 'female' ? 'selected' : '' ?>><?= __('female') ?></option>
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
                        <th class="ps-4">Code</th>
                        <th>Photo</th>
                        <th>Full Name</th>
                        <th>Position / Role</th>
                        <th>Phone</th>
                        <th>Joining Date</th>
                        <th>Base Salary</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($employees)): ?>
                        <?php foreach ($employees as $emp): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-info"><?= e($emp['employee_id']) ?></td>
                                <td>
                                    <?php if (!empty($emp['photo']) && file_exists(__DIR__ . '/../../' . $emp['photo'])): ?>
                                        <img src="<?= APP_URL . '/' . e($emp['photo']) ?>" alt="Photo" class="rounded-circle" width="36" height="36" style="object-fit: cover;">
                                    <?php else: ?>
                                        <img src="<?= APP_URL ?>/images/placeholder.svg" alt="Placeholder" class="rounded-circle" width="36" height="36">
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold text-dark"><?= e($emp['full_name']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($emp['position']) ?></span></td>
                                <td class="fw-semibold"><?= e($emp['phone']) ?></td>
                                <td class="text-muted"><?= format_date($emp['joining_date']) ?></td>
                                <td class="fw-bold text-success"><?= format_money($emp['salary']) ?></td>
                                <td>
                                    <?php if ($emp['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="view.php?id=<?= $emp['id'] ?>" class="btn btn-outline-info" title="View Profile"><i class="bi bi-eye"></i></a>
                                        <?php if (has_permission('employees_edit')): ?>
                                            <a href="edit.php?id=<?= $emp['id'] ?>" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <?php endif; ?>
                                        <?php if (has_permission('employees_delete')): ?>
                                            <a href="delete.php?id=<?= $emp['id'] ?>" class="btn btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">No staff employees found matching your criteria.</td>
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
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status_filter) ?>&gender=<?= urlencode($gender_filter) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
