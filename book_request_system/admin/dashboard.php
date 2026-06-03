<?php
/**
 * Admin Dashboard — view-only statistics
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';
requireAdmin();

// Super admin should be on their own panel
if ($_SESSION['role'] === 'superadmin') {
    header('Location: ../superadmin/dashboard.php');
    exit;
}

$db    = getDB();
$stats = [];

try {
    $stmt  = $db->query("SELECT COUNT(DISTINCT user_id) AS cnt FROM book_requests");
    $stats['unique_users'] = (int)$stmt->fetchColumn();

    $stmt  = $db->query("SELECT COUNT(*) AS cnt FROM book_requests");
    $stats['total_requests'] = (int)$stmt->fetchColumn();

    $stmt  = $db->query("SELECT COUNT(*) AS cnt FROM book_requests WHERE status = 'in_progress'");
    $stats['in_progress'] = (int)$stmt->fetchColumn();

    $stmt  = $db->query("SELECT COUNT(*) AS cnt FROM book_requests WHERE status = 'completed'");
    $stats['completed'] = (int)$stmt->fetchColumn();

    // Recent requests
    $stmt  = $db->query(
        "SELECT username, book_title, category, status, created_at
         FROM book_requests ORDER BY created_at DESC LIMIT 15"
    );
    $recent = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('Admin dashboard error: ' . $e->getMessage());
    $stats  = ['unique_users'=>0,'total_requests'=>0,'in_progress'=>0,'completed'=>0];
    $recent = [];
}

$pageTitle = 'Admin Dashboard';
include '../includes/header.php';
?>

<nav class="navbar">
    <div class="navbar-brand">🔐 Admin<span>Panel</span></div>
    <div class="nav-links">
        <span style="color:var(--muted); font-size:.85rem;">
            Logged in as <strong style="color:var(--gold);"><?= htmlspecialchars($_SESSION['username']) ?></strong>
        </span>
        <a href="../logout.php" class="nav-btn">Logout</a>
    </div>
</nav>

<div class="main-wrap">
    <h1 class="page-title">Dashboard Overview</h1>

    <!-- Stat Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-num"><?= $stats['unique_users'] ?></div>
            <div class="stat-label">Total Unique Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $stats['total_requests'] ?></div>
            <div class="stat-label">Total Book Requests</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:#3498db;"><?= $stats['in_progress'] ?></div>
            <div class="stat-label">Requests In Progress</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:var(--success);"><?= $stats['completed'] ?></div>
            <div class="stat-label">Completed Requests</div>
        </div>
    </div>

    <!-- Recent Requests Table -->
    <div class="card">
        <div class="card-title">Recent Requests</div>
        <?php if (empty($recent)): ?>
            <div class="empty-state"><div class="icon">📋</div><p>No requests yet.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Book Title</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['username']) ?></td>
                            <td><?= htmlspecialchars($r['book_title']) ?></td>
                            <td><?= htmlspecialchars($r['category']) ?></td>
                            <td>
                                <?php
                                $bm = ['pending'=>'badge-pending','in_progress'=>'badge-progress','completed'=>'badge-done'];
                                $lm = ['pending'=>'Pending','in_progress'=>'In Progress','completed'=>'Completed'];
                                ?>
                                <span class="badge <?= $bm[$r['status']] ?? '' ?>"><?= $lm[$r['status']] ?? $r['status'] ?></span>
                            </td>
                            <td style="color:var(--muted); font-size:.85rem;">
                                <?= date('M d, Y', strtotime($r['created_at'])) ?>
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
