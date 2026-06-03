<?php
/**
 * Super Admin — Manage all book requests (edit status, delete)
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
    $action    = $_POST['action'] ?? '';
    $requestId = (int)($_POST['request_id'] ?? 0);

    try {
        if ($action === 'update_status' && $requestId) {
            $newStatus = $_POST['status'] ?? '';
            $allowed   = ['pending', 'in_progress', 'completed'];

            if (!in_array($newStatus, $allowed)) {
                throw new Exception('Invalid status value.');
            }

            $stmt = $db->prepare("UPDATE book_requests SET status = ?, notified = 0 WHERE id = ?");
            $stmt->execute([$newStatus, $requestId]);
            $message = 'Request status updated successfully.';

        } elseif ($action === 'delete' && $requestId) {
            $stmt = $db->prepare('DELETE FROM book_requests WHERE id = ?');
            $stmt->execute([$requestId]);
            $message = 'Request deleted.';
        }
    } catch (Exception $e) {
        error_log('SA manage_requests error: ' . $e->getMessage());
        $message = 'Operation failed. Please try again.';
        $msgType = 'error';
    }
}

// ─── Fetch all requests ───────────────────────────────────────────────────
try {
    $stmt = $db->query(
        "SELECT id, username, email, book_title, category, status, created_at
         FROM book_requests ORDER BY created_at DESC"
    );
    $requests = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('SA fetch requests error: ' . $e->getMessage());
    $requests = [];
}

$pageTitle = 'Manage Requests';
include '../includes/header.php';
?>

<nav class="navbar">
    <div class="navbar-brand">👑 Super<span>Admin</span></div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_requests.php" class="active">Requests</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php" class="nav-btn">Logout</a>
    </div>
</nav>

<div class="main-wrap">
    <h1 class="page-title">Manage Book Requests</h1>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-title">All Requests (<?= count($requests) ?>)</div>

        <?php if (empty($requests)): ?>
            <div class="empty-state"><div class="icon">📋</div><p>No requests found.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>User</th>
                            <th>Email</th>
                            <th>Book Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $i => $req): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($req['username']) ?></td>
                            <td style="font-size:.82rem; color:var(--muted);"><?= htmlspecialchars($req['email']) ?></td>
                            <td><?= htmlspecialchars($req['book_title']) ?></td>
                            <td><?= htmlspecialchars($req['category']) ?></td>
                            <td>
                                <!-- Inline status update form -->
                                <form method="POST" action="" style="display:inline;">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                    <select name="status" onchange="this.form.submit()"
                                            style="background:var(--surface); color:var(--cream);
                                                   border:1px solid var(--border); border-radius:5px;
                                                   padding:.25rem .5rem; font-size:.82rem;">
                                        <option value="pending"     <?= $req['status']==='pending'     ? 'selected':'' ?>>Pending</option>
                                        <option value="in_progress" <?= $req['status']==='in_progress' ? 'selected':'' ?>>In Progress</option>
                                        <option value="completed"   <?= $req['status']==='completed'   ? 'selected':'' ?>>Completed</option>
                                    </select>
                                </form>
                            </td>
                            <td style="color:var(--muted); font-size:.82rem;">
                                <?= date('M d, Y', strtotime($req['created_at'])) ?>
                            </td>
                            <td>
                                <form method="POST" action=""
                                      onsubmit="return confirm('Delete this request permanently?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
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
