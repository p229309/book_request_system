<?php
/**
 * Super Admin — Manage Users (reset password, delete user)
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
    $userId = (int)($_POST['user_id'] ?? 0);

    try {
        if ($action === 'reset_password' && $userId) {
            // Generate random 10-char password
            $newPass = bin2hex(random_bytes(5));
            $hash    = password_hash($newPass, PASSWORD_DEFAULT);

            $stmt = $db->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hash, $userId]);

            $message = "Password reset. New temporary password: <strong>{$newPass}</strong> — Share this with the user securely.";

        } elseif ($action === 'delete_user' && $userId) {
            // Cascade deletes book_requests via FK
            $stmt = $db->prepare('DELETE FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $message = 'User account deleted.';
        }
    } catch (Exception $e) {
        error_log('SA manage_users error: ' . $e->getMessage());
        $message = 'Operation failed. Please try again.';
        $msgType = 'error';
    }
}

// ─── Fetch all users with request count ──────────────────────────────────
try {
    $stmt = $db->query(
        "SELECT u.id, u.username, u.email, u.created_at,
                COUNT(r.id) as request_count
         FROM users u
         LEFT JOIN book_requests r ON u.id = r.user_id
         GROUP BY u.id
         ORDER BY u.created_at DESC"
    );
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('SA fetch users error: ' . $e->getMessage());
    $users = [];
}

$pageTitle = 'Manage Users';
include '../includes/header.php';
?>

<nav class="navbar">
    <div class="navbar-brand">👑 Super<span>Admin</span></div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_requests.php">Requests</a>
        <a href="manage_users.php" class="active">Users</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php" class="nav-btn">Logout</a>
    </div>
</nav>

<div class="main-wrap">
    <h1 class="page-title">Manage Users</h1>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?>"><?= $message ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title">All Users (<?= count($users) ?>)</div>

        <?php if (empty($users)): ?>
            <div class="empty-state"><div class="icon">👤</div><p>No users found.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Requests</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $i => $user): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td style="color:var(--muted); font-size:.85rem;"><?= htmlspecialchars($user['email']) ?></td>
                            <td>
                                <span class="badge badge-pending"><?= $user['request_count'] ?></span>
                            </td>
                            <td style="color:var(--muted); font-size:.82rem;">
                                <?= date('M d, Y', strtotime($user['created_at'])) ?>
                            </td>
                            <td style="display:flex; gap:.5rem; flex-wrap:wrap;">
                                <!-- Reset Password -->
                                <form method="POST" action=""
                                      onsubmit="return confirm('Reset password for <?= htmlspecialchars(addslashes($user['username'])) ?>?');">
                                    <input type="hidden" name="action"  value="reset_password">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button class="btn btn-info btn-sm">Reset PW</button>
                                </form>
                                <!-- Delete User -->
                                <form method="POST" action=""
                                      onsubmit="return confirm('Permanently delete user <?= htmlspecialchars(addslashes($user['username'])) ?> and all their data?');">
                                    <input type="hidden" name="action"  value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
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

<?php include '../includes/footer.php'; ?>
