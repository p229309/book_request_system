<?php
/**
 * Logout — destroys session completely and redirects to homepage
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Determine redirect target before destroying session
$role = $_SESSION['role'] ?? 'user';

// Destroy session
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

// Redirect based on previous role
switch ($role) {
    case 'superadmin':
        header('Location: /superadmin/login.php');
        break;
    case 'admin':
        header('Location: /admin/login.php');
        break;
    default:
        header('Location: /user/login.php');
}
exit;
