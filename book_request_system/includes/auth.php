<?php
/**
 * Authentication helper
 * Call these functions at the top of protected pages
 */

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Require a logged-in regular user */
function requireUser(): void {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
        header('Location: /user/login.php');
        exit;
    }
}

/** Require a logged-in admin (regular or super) */
function requireAdmin(): void {
    $role = $_SESSION['role'] ?? '';
    if (empty($_SESSION['admin_id']) || !in_array($role, ['admin', 'superadmin'])) {
        header('Location: /admin/login.php');
        exit;
    }
}

/** Require a logged-in super admin */
function requireSuperAdmin(): void {
    if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== 'superadmin') {
        header('Location: /superadmin/login.php');
        exit;
    }
}

/** Return true if currently logged-in user is a regular user */
function isUser(): bool {
    return !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'user';
}

/** Return true if currently logged-in user is any admin */
function isAdmin(): bool {
    return !empty($_SESSION['admin_id']) && in_array($_SESSION['role'] ?? '', ['admin', 'superadmin']);
}
