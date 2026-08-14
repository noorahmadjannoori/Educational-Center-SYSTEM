<?php
/**
 * Educational Center Management System
 * Other Non-Fee Income Listings Dashboard
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/permissions.php';
require_once __DIR__ . '/../../../includes/lang.php';
require_once __DIR__ . '/../../../includes/functions.php';

require_login();
require_permission('income_view');

// Filters
$category_id = (int)($_GET['category_id'] ?? 0);
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = RECORDS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Fetch active categories for dropdown
$categories = [];
$res_cat = mysqli_query($conn, "SELECT id, name FROM income_categories WHERE status = 'active' ORDER BY name ASC");
while ($row = mysqli_fetch_assoc($res_cat)) {
    $categories[] = $row;
}

// Build query
$where_clauses = ["1=1"];
$params = [];
$types = "";

if ($category_id > 0) {
    $where_clauses[] = "oi.category_id = ?";
    $params[] = $category_id;
    $types .= "i";
}

if ($date_from !== '') {
    $where_clauses[] = "oi.income_date >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if ($date_to !== '') {
    $where_clauses[] = "oi.income_date <= ?";
    $params[] = $date_to;
    $types .= "s";
}

if ($search !== '') {
    $where_clauses[] = "(oi.received_from LIKE ? OR oi.description LIKE ? OR oi.reference_number LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

$where_str = implode(" AND ", $where_clauses);

// Count total
$count_query = "SELECT COUNT(*) FROM other_income oi WHERE $where_str";
$stmt = mysqli_prepare($conn, $count_query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $total_records);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

$total_pages = ceil($total_records / $limit);

// Fetch records
$data_query = "SELECT oi.*, ic.name AS category_name, u.username AS recorder
               FROM other_income oi
               JOIN income_categories ic ON oi.category_id = ic.id
               JOIN users u ON oi.recorded_by = u.id
               WHERE $where_str
               ORDER BY oi.income_date DESC, oi.id DESC
               LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$records = [];
$stmt = mysqli_prepare($conn, $data_query);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $records[] = $row;
    }
    mysqli_stmt_close($stmt);
}

require_once __DIR__ . '/../../../includes/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-center">
    <h2 class="h3 mb-0">Other Non-Fee Incomes</h2>
    <div class="d-flex gap-2">
        <a href="categories.php" class="btn btn-outline-secondary"><i class="bi bi-tag-fill me-1"></i>Manage Categories</a>
        <?php if (has_permission('income_add')): ?>
            <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i>Record Income</a>
        <?php endif; ?>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label small">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">-- All Categories --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $category_id === $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2_5">
                <label class="form-label small">From Date</label>
                <input type="date" name="date_from" class="form-input" value="<?= e($date_from) ?>">
            </div>
            <div class="col-md-2_5">
                <label class="form-label small">To Date</label>
                <input type="date" name="date_to" class="form-input" value="<?= e($date_to) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Search keywords</label>
                <input type="text" name="search" class="form-input" placeholder="Sender, description, reference..." value="<?= e($search) ?>">
            </div>
            <div class="col-12 text-end">
                <a href="index.php" class="btn btn-outline-secondary me-2">Reset</a>
                <button type="submit" class="btn btn-primary px-4">Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Listing Table -->
<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Amount</th>
                        <th>Received From</th>
                        <th>Reference / Ref#</th>
                        <th>Description</th>
                        <th>Recorded By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($records)): ?>
                        <?php foreach ($records as $row): ?>
                            <tr>
                                <td class="fw-bold"><?= format_date($row['income_date']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= e($row['category_name']) ?></span></td>
                                <td class="fw-bold text-success"><?= format_money($row['amount']) ?></td>
                                <td><?= e($row['received_from'] ?? '-') ?></td>
                                <td class="small text-muted font-monospace"><?= e($row['reference_number'] ?? '-') ?></td>
                                <td class="small text-muted text-wrap" style="max-width: 250px;"><?= e($row['description'] ?? '-') ?></td>
                                <td class="small"><?= e($row['recorder']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No other income records found matching criteria.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination -->
<?php if ($total_pages > 1): ?>
    <div class="d-flex justify-content-between align-items-center mt-4">
        <span class="small text-muted">Showing <?= $offset + 1 ?> to <?= min($offset + $limit, $total_records) ?> of <?= $total_records ?> records</span>
        <nav>
            <ul class="pagination mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?category_id=<?= $category_id ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>&search=<?= e($search) ?>&page=<?= $page - 1 ?>">Previous</a>
                </li>
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= $page === $i ? 'active' : '' ?>">
                        <a class="page-link" href="?category_id=<?= $category_id ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>&search=<?= e($search) ?>&page=<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?category_id=<?= $category_id ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>&search=<?= e($search) ?>&page=<?= $page + 1 ?>">Next</a>
                </li>
            </ul>
        </nav>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>
