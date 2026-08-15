<?php
/**
 * Educational Center Management System
 * Teaching Faculty Directory
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('teachers_view');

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
    $where_clauses[] = "(t.teacher_id LIKE ? OR t.full_name LIKE ? OR t.specialization LIKE ? OR t.phone LIKE ?)";
    $s_param = "%{$search}%";
    $params[] = $s_param;
    $params[] = $s_param;
    $params[] = $s_param;
    $params[] = $s_param;
    $types .= "ssss";
}

if ($status_filter !== '') {
    $where_clauses[] = "t.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if ($gender_filter !== '') {
    $where_clauses[] = "t.gender = ?";
    $params[] = $gender_filter;
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

// Count total
$count_sql = "SELECT COUNT(*) AS total FROM teachers t WHERE {$where_sql}";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$total_records = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$total_pages = ceil($total_records / $limit);

// Fetch teachers
$sql = "SELECT t.*, COUNT(cl.id) AS classes_count
        FROM teachers t
        LEFT JOIN classes cl ON t.id = cl.teacher_id AND cl.status = 'active'
        WHERE {$where_sql}
        GROUP BY t.id
        ORDER BY t.id DESC
        LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $sql);
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$teachers = [];
while ($row = mysqli_fetch_assoc($res)) {
    $teachers[] = $row;
}
mysqli_stmt_close($stmt);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0"><?= __('teachers') ?> Directory</h2>
        <span class="text-muted small">Manage academic teaching faculty records and class assignments</span>
    </div>
    <?php if (has_permission('teachers_add')): ?>
        <a href="add.php" class="btn btn-primary"><i class="bi bi-person-plus me-1"></i>Add New Teacher</a>
    <?php endif; ?>
</div>

<!-- Search & Filters -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by Teacher ID, name, specialization, or phone..." value="<?= e($search) ?>">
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
                        <th>Specialization</th>
                        <th>Phone</th>
                        <th>Assigned Active Classes</th>
                        <th>Joining Date</th>
                        <th>Status</th>
                        <th class="pe-4 text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($teachers)): ?>
                        <?php foreach ($teachers as $tch): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?= e($tch['teacher_id']) ?></td>
                                <td>
                                    <?php if (!empty($tch['photo']) && file_exists(__DIR__ . '/../../' . $tch['photo'])): ?>
                                        <img src="<?= APP_URL . '/' . e($tch['photo']) ?>" alt="Photo" class="rounded-circle" width="36" height="36" style="object-fit: cover;">
                                    <?php else: ?>
                                        <img src="<?= APP_URL ?>/images/placeholder.svg" alt="Placeholder" class="rounded-circle" width="36" height="36">
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold text-dark"><?= e($tch['full_name']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($tch['specialization']) ?></span></td>
                                <td class="fw-semibold"><?= e($tch['phone']) ?></td>
                                <td><span class="badge bg-info text-dark"><?= $tch['classes_count'] ?> Classes</span></td>
                                <td class="text-muted"><?= format_date($tch['joining_date']) ?></td>
                                <td>
                                    <?php if ($tch['status'] === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="btn-group btn-group-sm">
                                        <a href="view.php?id=<?= $tch['id'] ?>" class="btn btn-outline-info" title="View Profile"><i class="bi bi-eye"></i></a>
                                        <?php if (has_permission('teachers_edit')): ?>
                                            <a href="edit.php?id=<?= $tch['id'] ?>" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <?php endif; ?>
                                        <?php if (has_permission('teachers_delete')): ?>
                                            <a href="delete.php?id=<?= $tch['id'] ?>" class="btn btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">No teachers found matching your criteria.</td>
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
