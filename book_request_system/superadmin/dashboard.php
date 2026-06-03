<?php
/**
 * Super Admin Dashboard — overview stats + quick links
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';
requireSuperAdmin();

$db    = getDB();
$stats = [];

try {
    $stats['users']       = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['admins']      = (int)$db->query("SELECT COUNT(*) FROM admins WHERE is_super = 0")->fetchColumn();
    $stats['requests']    = (int)$db->query("SELECT COUNT(*) FROM book_requests")->fetchColumn();
    $stats['pending']     = (int)$db->query("SELECT COUNT(*) FROM book_requests WHERE status='pending'")->fetchColumn();
    $stats['in_progress'] = (int)$db->query("SELECT COUNT(*) FROM book_requests WHERE status='in_progress'")->fetchColumn();
    $stats['completed']   = (int)$db->query("SELECT COUNT(*) FROM book_requests WHERE status='completed'")->fetchColumn();
} catch (PDOException $e) {
    error_log('SA dashboard error: ' . $e->getMessage());
}

$pageTitle = 'Super Admin Dashboard';
include '../includes/header.php';
?>

<nav class="navbar">
    <div class="navbar-brand">👑 Super<span>Admin</span></div>
    <div class="nav-links">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="manage_requests.php">Requests</a>
        <a href="manage_users.php">Users</a>
        <a href="manage_admins.php">Admins</a>
        <a href="../logout.php" class="nav-btn">Logout</a>
    </div>
</nav>

<div class="main-wrap">
    <h1 class="page-title">System Overview</h1>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-num"><?= $stats['users'] ?? 0 ?></div>
            <div class="stat-label">Registered Users</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $stats['admins'] ?? 0 ?></div>
            <div class="stat-label">Admins</div>
        </div>
        <div class="stat-card">
            <div class="stat-num"><?= $stats['requests'] ?? 0 ?></div>
            <div class="stat-label">Total Requests</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:var(--pending);"><?= $stats['pending'] ?? 0 ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:#3498db;"><?= $stats['in_progress'] ?? 0 ?></div>
            <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-card">
            <div class="stat-num" style="color:var(--success);"><?= $stats['completed'] ?? 0 ?></div>
            <div class="stat-label">Completed</div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:1.2rem;">
        <a href="manage_requests.php" class="card" style="text-align:center; cursor:pointer; transition:border-color .2s;" onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
            <div style="font-size:2.5rem; margin-bottom:.8rem;">📋</div>
            <div class="card-title" style="margin-bottom:.3rem;">Manage Requests</div>
            <div style="color:var(--muted); font-size:.85rem;">Edit, update, delete book requests</div>
        </a>
        <a href="manage_users.php" class="card" style="text-align:center; cursor:pointer; transition:border-color .2s;" onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
            <div style="font-size:2.5rem; margin-bottom:.8rem;">👤</div>
            <div class="card-title" style="margin-bottom:.3rem;">Manage Users</div>
            <div style="color:var(--muted); font-size:.85rem;">Reset passwords, remove accounts</div>
        </a>
        <a href="manage_admins.php" class="card" style="text-align:center; cursor:pointer; transition:border-color .2s;" onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
            <div style="font-size:2.5rem; margin-bottom:.8rem;">🔐</div>
            <div class="card-title" style="margin-bottom:.3rem;">Manage Admins</div>
            <div style="color:var(--muted); font-size:.85rem;">Add or remove admin accounts</div>
        </a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
