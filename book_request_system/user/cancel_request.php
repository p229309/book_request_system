<?php
/**
 * Cancel a pending book request (user action)
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';
requireUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php');
    exit;
}

$requestId = (int)($_POST['request_id'] ?? 0);
$userId    = $_SESSION['user_id'];

if (!$requestId) {
    header('Location: dashboard.php?msg=invalid');
    exit;
}

try {
    $db = getDB();

    // Only cancel if it belongs to this user AND is still pending
    $stmt = $db->prepare(
        "DELETE FROM book_requests
         WHERE id = ? AND user_id = ? AND status = 'pending'"
    );
    $stmt->execute([$requestId, $userId]);

    if ($stmt->rowCount() > 0) {
        header('Location: dashboard.php?msg=cancelled');
    } else {
        header('Location: dashboard.php?msg=notfound');
    }
} catch (PDOException $e) {
    error_log('Cancel request error: ' . $e->getMessage());
    header('Location: dashboard.php?msg=error');
}
exit;
