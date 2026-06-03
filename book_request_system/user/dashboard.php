<?php
/**
 * User Dashboard - view own book requests, see status updates, cancel pending
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';
requireUser();

$db          = getDB();
$userId      = $_SESSION['user_id'];
$username    = $_SESSION['username'];
$notifications = [];

try {
    // Fetch requests with notification check
    $stmt = $db->prepare(
        'SELECT id, book_title, category, status, notified, updated_at
         FROM book_requests
         WHERE user_id = ?
         ORDER BY updated_at DESC'
    );
    $stmt->execute([$userId]);
    $requests = $stmt->fetchAll();

    // Collect unread status-change notifications
    foreach ($requests as $req) {
        if (!$req['notified'] && $req['status'] !== 'pending') {
            $label = $req['status'] === 'in_progress' ? 'in progress' : 'completed';
            $notifications[] = "Your request for <strong>" . htmlspecialchars($req['book_title']) . "</strong> is now <em>{$label}</em>.";

            // Mark as notified
            $upd = $db->prepare('UPDATE book_requests SET notified = 1 WHERE id = ?');
            $upd->execute([$req['id']]);
        }
    }
} catch (PDOException $e) {
    error_log('Dashboard error: ' . $e->getMessage());
    $requests = [];
}

$pageTitle = 'My Dashboard';
include '../includes/header.php';
?>

<!-- Navbar -->
<nav class="navbar">
    <div class="navbar-brand">📚 Book<span>Vault</span></div>
    <div class="nav-links">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="request_book.php">Request a Book</a>
        <a href="<?php echo '/' . explode('/', trim($_SERVER['SCRIPT_NAME'], '/'))[0]; ?>/logout.php" class="nav-btn">Logout</a>
    </div>
</nav>

<div class="main-wrap">
    <h1 class="page-title">Welcome, <?= htmlspecialchars($username) ?> 👋</h1>

    <?php foreach ($notifications as $note): ?>
        <div class="alert alert-info">🔔 <?= $note ?></div>
    <?php endforeach; ?>

    <div class="card">
        <div class="card-title">My Book Requests</div>

        <?php if (empty($requests)): ?>
            <div class="empty-state">
                <div class="icon">📖</div>
                <p>No book requests yet. <a href="request_book.php">Request your first book!</a></p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Book Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Requested</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $i => $req): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= htmlspecialchars($req['book_title']) ?></td>
                            <td><?= htmlspecialchars($req['category']) ?></td>
                            <td>
                                <?php
                                $badgeMap = [
                                    'pending'     => 'badge-pending',
                                    'in_progress' => 'badge-progress',
                                    'completed'   => 'badge-done',
                                ];
                                $labelMap = [
                                    'pending'     => 'Pending',
                                    'in_progress' => 'In Progress',
                                    'completed'   => 'Completed',
                                ];
                                $bc = $badgeMap[$req['status']] ?? 'badge-pending';
                                $bl = $labelMap[$req['status']] ?? ucfirst($req['status']);
                                ?>
                                <span class="badge <?= $bc ?>"><?= $bl ?></span>
                            </td>
                            <td style="color:var(--muted); font-size:.85rem;">
                                <?= date('M d, Y', strtotime($req['updated_at'])) ?>
                            </td>
                            <td>
                                <?php if ($req['status'] === 'pending'): ?>
                                    <form method="POST" action="cancel_request.php"
                                          onsubmit="return confirm('Cancel this request?');">
                                        <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                        <button class="btn btn-danger btn-sm">Cancel</button>
                                    </form>
                                <?php else: ?>
                                    <span style="color:var(--muted); font-size:.82rem;">—</span>
                                <?php endif; ?>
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
