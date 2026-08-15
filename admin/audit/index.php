<?php
/**
 * Educational Center Management System
 * System Audit Log Viewer
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('users_view'); // Admin audit viewing permission

$search = trim($_GET['search'] ?? '');
$module = trim($_GET['module'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($search !== '') {
    $where_clauses[] = "(a.action LIKE ? OR a.description LIKE ? OR u.username LIKE ?)";
    $s_param = "%{$search}%";
    $params[] = $s_param;
    $params[] = $s_param;
    $params[] = $s_param;
    $types .= "sss";
}

if ($module !== '') {
    $where_clauses[] = "a.module = ?";
    $params[] = $module;
    $types .= "s";
}

$where_sql = implode(" AND ", $where_clauses);

// Count total
$count_sql = "SELECT COUNT(*) AS total FROM audit_logs a LEFT JOIN users u ON a.user_id = u.id WHERE {$where_sql}";
$stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$total_records = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

$total_pages = ceil($total_records / $limit);

// Fetch logs
$sql = "SELECT a.*, u.username
        FROM audit_logs a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE {$where_sql}
        ORDER BY a.id DESC
        LIMIT ? OFFSET ?";

$stmt = mysqli_prepare($conn, $sql);
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$logs = [];
while ($row = mysqli_fetch_assoc($res)) {
    $logs[] = $row;
}
mysqli_stmt_close($stmt);

// Fetch distinct modules for filter
$modules = [];
$mod_res = mysqli_query($conn, "SELECT DISTINCT module FROM audit_logs ORDER BY module ASC");
if ($mod_res) {
    while ($m = mysqli_fetch_assoc($mod_res)) {
        if ($m['module']) $modules[] = $m['module'];
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0">System Audit Trail Logs</h2>
        <span class="text-muted small">Monitor administrative actions, financial receipts, and system events</span>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control" placeholder="Search by user, action, or description..." value="<?= e($search) ?>">
            </div>
            <div class="col-md-4">
                <select name="module" class="form-select">
                    <option value="">All Modules</option>
                    <?php foreach ($modules as $mod): ?>
                        <option value="<?= e($mod) ?>" <?= $module === $mod ? 'selected' : '' ?>><?= e(ucfirst($mod)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Search</button>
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
                        <th class="ps-4">ID</th>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Module</th>
                        <th>Action</th>
                        <th>Description</th>
                        <th class="pe-4">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="ps-4 text-muted">#<?= $log['id'] ?></td>
                                <td class="fw-semibold text-dark"><?= format_date($log['created_at']) ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= e($log['username'] ?: 'System') ?></span>
                                </td>
                                <td><span class="badge bg-secondary"><?= e(strtoupper($log['module'])) ?></span></td>
                                <td class="fw-bold text-primary"><?= e($log['action']) ?></td>
                                <td><?= e($log['description']) ?></td>
                                <td class="pe-4 text-muted small"><?= e($log['ip_address'] ?: '127.0.0.1') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">No audit trail entries found matching your query.</td>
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
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&module=<?= urlencode($module) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
