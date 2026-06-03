<?php
/**
 * User Login
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';

if (isUser()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = 'Please enter your username and password.';
    } else {
        try {
            $db   = getDB();
            $stmt = $db->prepare('SELECT id, username, email, password FROM users WHERE username = ?');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Set session
                session_regenerate_id(true);
                $_SESSION['user_id']  = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email']    = $user['email'];
                $_SESSION['role']     = 'user';
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (PDOException $e) {
            error_log('Login error: ' . $e->getMessage());
            $error = 'Login failed. Please try again.';
        }
    }
}

$pageTitle = 'User Login';
include '../includes/header.php';
?>

<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-logo">📚 BookVault</div>
        <div class="auth-sub">Sign in to your account</div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       placeholder="Your username" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Your password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%; margin-top:.5rem;">
                Sign In
            </button>
        </form>

        <p style="text-align:center; margin-top:1.2rem; color:var(--muted); font-size:.88rem;">
            Don't have an account? <a href="register.php">Register here</a>
        </p>
        <p style="text-align:center; margin-top:.5rem; color:var(--muted); font-size:.82rem;">
            <a href="../admin/login.php">Admin Login</a> &nbsp;·&nbsp;
            <a href="../superadmin/login.php">Super Admin Login</a>
        </p>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
