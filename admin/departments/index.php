<?php
/**
 * Educational Center Management System
 * Departments Directory - List
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();
require_permission('departments_view');

// Search query
$search = trim($_GET['search'] ?? '');

$sql = "SELECT d.*,
               (SELECT COUNT(*) FROM courses c WHERE c.department_id = d.id) AS course_count
        FROM departments d";
if ($search !== '') {
    $sql .= " WHERE d.name LIKE ?";
}
$sql .= " ORDER BY d.id DESC";

$stmt = mysqli_prepare($conn, $sql);
if ($search !== '') {
    $like_search = "%$search%";
    mysqli_stmt_bind_param($stmt, "s", $like_search);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0"><?= __('departments') ?></h2>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="<?= APP_URL ?>/index.php"><?= __('dashboard') ?></a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= __('departments') ?></li>
            </ol>
        </nav>
    </div>
    <?php if (has_permission('departments_add')): ?>
        <a href="add.php" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i><?= __('add_new') ?></a>
    <?php endif; ?>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-center">
            <div class="col-md-9">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by department name..." value="<?= e($search) ?>">
                </div>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100"><?= __('search') ?></button>
                <?php if ($search !== ''): ?>
                    <a href="index.php" class="btn btn-outline-secondary w-100"><?= __('reset') ?></a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">ID</th>
                        <th><?= __('name') ?></th>
                        <th><?= __('description') ?></th>
                        <th>Courses count</th>
                        <th><?= __('status') ?></th>
                        <th class="pe-4 text-end"><?= __('actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="ps-4 text-muted">#<?= $row['id'] ?></td>
                                <td class="fw-bold text-dark"><?= e($row['name']) ?></td>
                                <td class="text-muted small"><?= e($row['description'] ?: '-') ?></td>
                                <td><span class="badge bg-secondary"><?= (int)$row['course_count'] ?> Courses</span></td>
                                <td>
                                    <?php if ($row['status'] === 'active'): ?>
                                        <span class="badge bg-success"><?= __('active') ?></span>
                                    <?php else: ?>
                                        <span class="badge bg-danger"><?= __('inactive') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="pe-4 text-end">
                                    <div class="d-flex justify-content-end gap-2">
                                        <?php if (has_permission('departments_edit')): ?>
                                            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-primary" title="<?= __('edit') ?>"><i class="bi bi-pencil"></i></a>
                                        <?php endif; ?>
                                        <?php if (has_permission('departments_delete')): ?>
                                            <form method="POST" action="delete.php" onsubmit="return confirm('<?= __('delete_confirm') ?>');" class="d-inline">
                                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="<?= __('delete') ?>"><i class="bi bi-trash"></i></button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted"><?= __('no_records') ?></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
