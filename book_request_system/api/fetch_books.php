<?php
/**
 * API Handler: fetch books from Google Books API
 * Called via fetch()/FormData from the browser — returns JSON
 * Rate limit: max 5 calls per user per 24 hours
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');

require_once '../config/db.php';
require_once '../includes/auth.php';

// Must be logged-in user
if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'user') {
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Invalid request method.']);
    exit;
}

$userId   = $_SESSION['user_id'];
$category = trim($_POST['category'] ?? '');

// Map category to API query
$queryMap = [
    'App Development'    => 'web+development',
    'Mobile Development' => 'mobile+development',
    'AI'                 => 'artificial+intelligence',
];

if (!isset($queryMap[$category])) {
    echo json_encode(['error' => 'Invalid category.']);
    exit;
}

try {
    $db = getDB();

    // ─── Rate Limit Check ──────────────────────────────────────────────
    $stmt = $db->prepare(
        "SELECT COUNT(*) as cnt FROM api_calls
         WHERE user_id = ? AND called_at > NOW() - INTERVAL 24 HOUR"
    );
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if ((int)$row['cnt'] >= 5) {
        echo json_encode(['error' => 'API rate limit reached. You can fetch books up to 5 times per 24 hours.']);
        exit;
    }

    // ─── Check if we already have books for this category ─────────────
    $stmt = $db->prepare('SELECT title, author FROM books WHERE category = ? LIMIT 20');
    $stmt->execute([$category]);
    $existing = $stmt->fetchAll();

    if ($existing) {
        // Return cached books without hitting API again
        echo json_encode(['books' => $existing, 'source' => 'cache']);
        exit;
    }

    // ─── Call Google Books API ─────────────────────────────────────────
    $apiUrl = 'https://www.googleapis.com/books/v1/volumes?q=' . $queryMap[$category] . '&maxResults=20';
    $response = @file_get_contents($apiUrl);

    if ($response === false) {
        echo json_encode(['error' => 'Failed to reach Google Books API. Please try again later.']);
        exit;
    }

    $data = json_decode($response, true);

    if (!isset($data['items']) || empty($data['items'])) {
        echo json_encode(['error' => 'No books found for this category.']);
        exit;
    }

    // ─── Log API call ──────────────────────────────────────────────────
    $logStmt = $db->prepare('INSERT INTO api_calls (user_id) VALUES (?)');
    $logStmt->execute([$userId]);

    // ─── Extract & insert books ────────────────────────────────────────
    $books  = [];
    $insert = $db->prepare(
        'INSERT IGNORE INTO books (title, author, category) VALUES (?, ?, ?)'
    );

    foreach ($data['items'] as $item) {
        $info   = $item['volumeInfo'] ?? [];
        $title  = trim($info['title'] ?? '');
        $author = implode(', ', $info['authors'] ?? ['Unknown']);

        if (!$title) continue;

        $insert->execute([$title, $author, $category]);
        $books[] = ['title' => $title, 'author' => $author];
    }

    echo json_encode(['books' => $books, 'source' => 'api']);

} catch (PDOException $e) {
    error_log('fetch_books error: ' . $e->getMessage());
    echo json_encode(['error' => 'Database error. Please try again.']);
}