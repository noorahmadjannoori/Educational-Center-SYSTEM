<?php
/**
 * Educational Center Management System
 * System Notifications Center UI
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';
require_once __DIR__ . '/../../includes/lang.php';
require_once __DIR__ . '/../../includes/functions.php';

require_login();

$user_id = current_user_id();

// Handle Mark All as Read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (verify_csrf_token($_POST['csrf_token'] ?? '')) {
        if ($_POST['action'] === 'mark_all_read') {
            $stmt = mysqli_prepare($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('success', "All notifications marked as read.");
            redirect('index.php');
        } elseif ($_POST['action'] === 'mark_read' && isset($_POST['id'])) {
            $nid = (int)$_POST['id'];
            $stmt = mysqli_prepare($conn, "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $nid, $user_id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('success', "Notification marked as read.");
            redirect('index.php');
        }
    }
}

// Fetch user notifications
$notifications = [];
$stmt = mysqli_prepare($conn, "SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($row = mysqli_fetch_assoc($res)) {
    $notifications[] = $row;
}
mysqli_stmt_close($stmt);

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h3 mb-0">Notifications Center</h2>
        <span class="text-muted small">View recent system updates, fee alerts, and notices</span>
    </div>
    <div>
        <form method="POST" action="" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <input type="hidden" name="action" value="mark_all_read">
            <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-check2-all me-1"></i>Mark All as Read</button>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-body p-0">
        <div class="list-group list-group-flush">
            <?php if (!empty($notifications)): ?>
                <?php foreach ($notifications as $n): ?>
                    <?php
                    $badge_class = 'bg-info';
                    if ($n['type'] === 'success') $badge_class = 'bg-success';
                    if ($n['type'] === 'warning') $badge_class = 'bg-warning text-dark';
                    if ($n['type'] === 'danger') $badge_class = 'bg-danger';
                    ?>
                    <div class="list-group-item p-3 <?= !$n['is_read'] ? 'bg-light fw-semibold' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div>
                                <span class="badge <?= $badge_class ?> me-2"><?= e(strtoupper($n['type'])) ?></span>
                                <span class="fw-bold text-dark"><?= e($n['title']) ?></span>
                            </div>
                            <small class="text-muted"><?= format_date($n['created_at']) ?></small>
                        </div>
                        <p class="mb-1 text-secondary small"><?= e($n['message']) ?></p>
                        <?php if (!$n['is_read']): ?>
                            <form method="POST" action="" class="mt-2 text-end">
                                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="id" value="<?= $n['id'] ?>">
                                <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none">Mark as read</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-bell-slash fs-1 d-block mb-2"></i>
                    No notifications available.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
