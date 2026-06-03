<?php
/**
 * Super Admin Login
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';

if ($_SESSION['role'] ?? '' === 'superadmin') {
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
            $stmt = $db->prepare('SELECT id, username, password FROM admins WHERE username = ? AND is_super = 1');
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['username'] = $admin['username'];
                $_SESSION['role']     = 'superadmin';
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid super admin credentials.';
            }
        } catch (PDOException $e) {
            error_log('Super admin login error: ' . $e->getMessage());
            $error = 'Login failed. Please try again.';
        }
    }
}

$pageTitle = 'Super Admin Login';
include '../includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo" style="font-size:1.6rem;">👑 Super Admin</div>
        <div class="auth-sub">Full System Control</div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Super Admin Username</label>
                <input type="text" name="username"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       placeholder="superadmin" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:.5rem;">
                Sign In as Super Admin
            </button>
        </form>

        <p style="text-align:center; margin-top:1.2rem; color:var(--muted); font-size:.85rem;">
            <a href="../user/login.php">← Back to User Login</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
