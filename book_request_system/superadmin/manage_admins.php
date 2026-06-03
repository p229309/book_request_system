<?php
/**
 * Super Admin — Manage Admins (add new admin, delete admin)
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';
requireSuperAdmin();

$db      = getDB();
$message = '';
$msgType = 'success';

// ─── Handle POST actions ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add_admin') {
            $newUsername = trim(htmlspecialchars($_POST['new_username'] ?? ''));
            $newPassword = $_POST['new_password'] ?? '';

            if (!$newUsername || !$newPassword) {
                throw new Exception('Username and password are required.');
            }
            if (strlen($newPassword) < 6) {
                throw new Exception('Password must be at least 6 characters.');
            }

            // Check duplicate
            $stmt = $db->prepare('SELECT id FROM admins WHERE username = ?');
            $stmt->execute([$newUsername]);
            if ($stmt->fetch()) {
                throw new Exception('Admin username already exists.');
            }

            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare('INSERT INTO admins (username, password, is_super) VALUES (?, ?, 0)');
            $stmt->execute([$newUsername, $hash]);
            $message = "Admin <strong>" . htmlspecialchars($newUsername) . "</strong> created successfully.";

        } elseif ($action === 'delete_admin') {
            $adminId = (int)($_POST['admin_id'] ?? 0);

            // Never delete super admin
            $stmt = $db->prepare('SELECT is_super FROM admins WHERE id = ?');
            $stmt->execute([$adminId]);
            $target = $stmt->fetch();

            if (!$target) {
                throw new Exception('Admin not found.');
            }
            if ($target['is_super']) {
                throw new Exception('Cannot delete the Super Admin account.');
            }

            $stmt = $db->prepare('DELETE FROM admins WHERE id = ? AND is_super = 0');
            $stmt->execute([$adminId]);
            $message = 'Admin deleted successfully.';
        }
    } catch (Exception $e) {
        error_log('SA manage_admins error: ' . $e->getMessage());
        $message = $e->getMessage();
        $msgType = 'error';
    }
}

// ─── Fetch all non-super admins ───────────────────────────────────────────
try {
    $stmt  = $db->query("SELECT id, username, created_at FROM admins WHERE is_super = 0 ORDER BY created_at DESC");
    $admins = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('SA fetch admins error: ' . $e->getMessage());
    $admins = [];
}

$pageTitle = 'Manage Admins';
include '../includes/header.php';
?>

<nav class="navbar">
    <div class="navbar-brand">👑 Super<span>Admin</span></div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_requests.php">Requests</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_admins.php" class="active">Admins</a>
        <a href="../logout.php" class="nav-btn">Logout</a>
    </div>
</nav>

<div class="main-wrap">
    <h1 class="page-title">Manage Admins</h1>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?>"><?= $message ?></div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1.5fr; gap:1.5rem; align-items:start;">

        <!-- Add Admin Form -->
        <div class="card">
            <div class="card-title">Add New Admin</div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_admin">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="new_username" placeholder="Admin username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="new_password" placeholder="Min. 6 characters" required>
                </div>
                <button type="submit" class="btn btn-primary" style="width:100%;">
                    Create Admin
                </button>
            </form>
        </div>

        <!-- Admin List -->
        <div class="card">
            <div class="card-title">Current Admins (<?= count($admins) ?>)</div>
            <?php if (empty($admins)): ?>
                <div class="empty-state"><div class="icon">🔐</div><p>No admins yet.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Username</th>
                                <th>Added</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($admins as $i => $admin): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars($admin['username']) ?></td>
                                <td style="color:var(--muted); font-size:.82rem;">
                                    <?= date('M d, Y', strtotime($admin['created_at'])) ?>
                                </td>
                                <td>
                                    <form method="POST" action=""
                                          onsubmit="return confirm('Delete admin <?= htmlspecialchars(addslashes($admin['username'])) ?>?');">
                                        <input type="hidden" name="action"   value="delete_admin">
                                        <input type="hidden" name="admin_id" value="<?= $admin['id'] ?>">
                                        <button class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include '../includes/footer.php'; ?>
