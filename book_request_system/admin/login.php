<?php
/**
 * Admin Login
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';

if (isAdmin()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Please enter your credentials.';
    } else {
        try {
            $db   = getDB();
            $stmt = $db->prepare('SELECT id, username, password, is_super FROM admins WHERE username = ?');
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['role']     = $admin['is_super'] ? 'superadmin' : 'admin';

                // Route to appropriate panel
                if ($admin['is_super']) {
                    header('Location: ../superadmin/dashboard.php');
                } else {
                    header('Location: dashboard.php');
                }
                exit;
            } else {
                $error = 'Invalid admin credentials.';
            }
        } catch (PDOException $e) {
            error_log('Admin login error: ' . $e->getMessage());
            $error = 'Login failed. Please try again.';
        }
    }
}

$pageTitle = 'Admin Login';
include '../includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo" style="font-size:1.6rem;">🔐 Admin Panel</div>
        <div class="auth-sub">BookVault Administration</div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Admin Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       placeholder="Admin username" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Admin password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:.5rem;">
                Sign In as Admin
            </button>
        </form>

        <p style="text-align:center; margin-top:1.2rem; color:var(--muted); font-size:.85rem;">
            <a href="../user/login.php">← Back to User Login</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
