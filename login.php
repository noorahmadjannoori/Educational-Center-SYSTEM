<?php
/**
 * Educational Center Management System
 * Login Page
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/functions.php';

// Redirect authenticated users to their dashboard
redirect_logged_in();

$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $lang_post = $_POST['lang'] ?? 'en';
    $submitted_csrf = $_POST['csrf_token'] ?? '';

    // Verify CSRF
    if (!verify_csrf_token($submitted_csrf)) {
        $error_msg = __('invalid_input');
    } else {
        if (empty($username) || empty($password)) {
            $error_msg = __('invalid_login');
        } else {
            // Prepared statement to find user
            $stmt = mysqli_prepare($conn, "SELECT `id`, `username`, `password`, `role`, `status`, `teacher_id`, `student_id` FROM `users` WHERE `username` = ? LIMIT 1");
            if ($stmt) {
                mysqli_stmt_bind_param($stmt, "s", $username);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);

                if ($user = mysqli_fetch_assoc($result)) {
                    // Verify account status
                    if ($user['status'] !== 'active') {
                        $error_msg = __('account_inactive');
                    } else {
                        // Verify secure password hash
                        if (password_verify($password, $user['password'])) {
                            // Successful Login!
                            session_regenerate_id(true); // Prevent session fixation

                            $_SESSION['user_id'] = (int)$user['id'];
                            $_SESSION['username'] = $user['username'];
                            $_SESSION['role'] = $user['role'];
                            $_SESSION['teacher_id'] = $user['teacher_id'] ? (int)$user['teacher_id'] : null;
                            $_SESSION['student_id'] = $user['student_id'] ? (int)$user['student_id'] : null;
                            $_SESSION['last_activity'] = time();
                            $_SESSION['language'] = $lang_post;

                            // Log last login
                            $now = date('Y-m-d H:i:s');
                            $update_stmt = mysqli_prepare($conn, "UPDATE `users` SET `last_login` = ? WHERE `id` = ?");
                            if ($update_stmt) {
                                mysqli_stmt_bind_param($update_stmt, "si", $now, $user['id']);
                                mysqli_stmt_execute($update_stmt);
                                mysqli_stmt_close($update_stmt);
                            }

                            // Log Audit Action
                            log_audit_action('login', 'authentication', $user['id'], "User logged in successfully");

                            // Redirect based on role
                            redirect_by_role();
                        } else {
                            $error_msg = __('invalid_login');
                        }
                    }
                } else {
                    $error_msg = __('invalid_login');
                }
                mysqli_stmt_close($stmt);
            } else {
                $error_msg = __('error_save');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= e($current_lang) ?>" dir="<?= $is_rtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= __('login') ?> | <?= __('app_name') ?></title>
    <!-- Local Bootstrap 5 CSS -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap/bootstrap.min.css">
    <!-- Local Bootstrap Icons -->
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/vendor/bootstrap-icons/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f4f6f9;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            background: #ffffff;
        }
        .logo-container {
            text-align: center;
            margin-bottom: 2rem;
        }
        .logo-container i {
            font-size: 3rem;
            color: #0d6efd;
        }
        .logo-container h4 {
            margin-top: 0.5rem;
            font-weight: 700;
            color: #333333;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="logo-container">
        <i class="bi bi-mortarboard-fill"></i>
        <h4><?= __('app_name') ?></h4>
        <small class="text-muted"><?= __('login_title') ?></small>
    </div>

    <!-- Language Selector on Top of Card -->
    <div class="d-flex justify-content-end mb-3">
        <a href="?lang=en" class="btn btn-sm btn-outline-secondary me-1 <?= $current_lang === 'en' ? 'active' : '' ?>">English</a>
        <a href="?lang=ps" class="btn btn-sm btn-outline-secondary <?= $current_lang === 'ps' ? 'active' : '' ?>">پښتو</a>
    </div>

    <?php if (!empty($error_msg)): ?>
        <div class="alert alert-danger" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= e($error_msg) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['timeout'])): ?>
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-clock-fill me-2"></i>
            Your session has expired. Please login again.
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <?php csrf_field(); ?>
        <!-- Hidden Lang Setting -->
        <input type="hidden" name="lang" value="<?= e($current_lang) ?>">

        <div class="mb-3">
            <label for="username" class="form-label"><?= __('username') ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                <input type="text" class="form-control" id="username" name="username" required autocomplete="username" autofocus>
            </div>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label"><?= __('password') ?></label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                <input type="password" class="form-control" id="password" name="password" required autocomplete="current-password">
                <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                    <i class="bi bi-eye-fill"></i>
                </button>
            </div>
        </div>

        <div class="d-grid">
            <button type="submit" class="btn btn-primary btn-lg"><?= __('sign_in') ?></button>
        </div>
    </form>
</div>

<!-- Local Bootstrap 5 JS -->
<script src="<?= APP_URL ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js"></script>
<script>
    // Password toggle visibility
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');

    togglePassword.addEventListener('click', function (e) {
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);
        this.querySelector('i').classList.toggle('bi-eye-fill');
        this.querySelector('i').classList.toggle('bi-eye-slash-fill');
    });
</script>
</body>
</html>
