<?php
/**
 * Request a Book - category select loads books via JS fetch, user submits request form
 */
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../includes/auth.php';
requireUser();

$db       = getDB();
$userId   = $_SESSION['user_id'];
$username = $_SESSION['username'];
$email    = $_SESSION['email'];
$error    = '';
$success  = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $category   = htmlspecialchars(trim($_POST['category'] ?? ''));
    $book_title = htmlspecialchars(trim($_POST['book_title'] ?? ''));

    $allowed_categories = ['App Development', 'Mobile Development', 'AI'];

    if (!$category || !$book_title) {
        $error = 'Please select a category and book title.';
    } elseif (!in_array($category, $allowed_categories)) {
        $error = 'Invalid category selected.';
    } else {
        try {
            // Check for duplicate active request
            $stmt = $db->prepare(
                "SELECT id FROM book_requests
                 WHERE user_id = ? AND book_title = ? AND status != 'completed'"
            );
            $stmt->execute([$userId, $book_title]);
            if ($stmt->fetch()) {
                $error = 'You already have an active request for this book.';
            } else {
                $stmt = $db->prepare(
                    'INSERT INTO book_requests (user_id, username, email, category, book_title)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([$userId, $username, $email, $category, $book_title]);
                $success = 'Your book request has been submitted!';
            }
        } catch (PDOException $e) {
            error_log('Request submit error: ' . $e->getMessage());
            $error = 'Failed to submit request. Please try again.';
        }
    }
}

$pageTitle = 'Request a Book';
include '../includes/header.php';
?>

<nav class="navbar">
    <div class="navbar-brand">📚 Book<span>Vault</span></div>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="request_book.php" class="active">Request a Book</a>
        <a href="../logout.php" class="nav-btn">Logout</a>
    </div>
</nav>

<div class="main-wrap">
    <h1 class="page-title">Request a Book</h1>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= $error ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?> <a href="dashboard.php">View requests →</a></div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem;">

        <!-- Category Selector (triggers API fetch) -->
        <div class="card">
            <div class="card-title">Browse Books</div>
            <div class="form-group">
                <label>Select Category</label>
                <select id="categorySelect">
                    <option value="">— Choose a category —</option>
                    <option value="App Development">App Development</option>
                    <option value="Mobile Development">Mobile Development</option>
                    <option value="AI">Artificial Intelligence</option>
                </select>
            </div>
            <div id="apiStatus" style="color:var(--muted); font-size:.85rem; margin-bottom:1rem;"></div>
            <div id="bookListWrap" style="max-height:300px; overflow-y:auto;"></div>
        </div>

        <!-- Request Form -->
        <div class="card">
            <div class="card-title">Submit Request</div>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" value="<?= htmlspecialchars($username) ?>" readonly>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" value="<?= htmlspecialchars($email) ?>" readonly>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" id="formCategory" required>
                        <option value="">— Select category —</option>
                        <option value="App Development">App Development</option>
                        <option value="Mobile Development">Mobile Development</option>
                        <option value="AI">Artificial Intelligence</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Book Title</label>
                    <select name="book_title" id="formBookTitle" required>
                        <option value="">— Load books by selecting a category —</option>
                    </select>
                </div>
                <button type="submit" name="submit_request" class="btn btn-primary" style="width:100%;">
                    Submit Request
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// ─── Category select → fetch books via PHP handler ─────────────────────────

const categorySelect = document.getElementById('categorySelect');
const formCategory   = document.getElementById('formCategory');
const formBookTitle  = document.getElementById('formBookTitle');
const apiStatus      = document.getElementById('apiStatus');
const bookListWrap   = document.getElementById('bookListWrap');

// Cache so we don't re-fetch the same category
const bookCache = {};

categorySelect.addEventListener('change', async () => {
    const cat = categorySelect.value;
    if (!cat) { bookListWrap.innerHTML = ''; apiStatus.textContent = ''; return; }

    // Sync the form category dropdown
    formCategory.value = cat;

    // Use cache if available
    if (bookCache[cat]) {
        renderBooks(bookCache[cat], cat);
        return;
    }

    apiStatus.innerHTML = '<span class="spinner"></span> Fetching books…';
    bookListWrap.innerHTML = '';

    const formData = new FormData();
    formData.append('category', cat);

    try {
        const res  = await fetch('../api/fetch_books.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.error) {
            apiStatus.textContent = '⚠ ' + data.error;
            apiStatus.style.color = '#e74c3c';
        } else {
            bookCache[cat] = data.books;
            apiStatus.textContent = '';
            renderBooks(data.books, cat);
        }
    } catch (err) {
        apiStatus.textContent = '⚠ Failed to load books. Please try again.';
        apiStatus.style.color = '#e74c3c';
    }
});

function renderBooks(books, category) {
    if (!books || books.length === 0) {
        bookListWrap.innerHTML = '<p style="color:var(--muted);">No books found.</p>';
        return;
    }

    // Populate the form select
    formBookTitle.innerHTML = '<option value="">— Select a book —</option>';
    books.forEach(b => {
        const opt = document.createElement('option');
        opt.value = b.title;
        opt.textContent = b.title;
        formBookTitle.appendChild(opt);
    });

    // Render book list cards
    bookListWrap.innerHTML = books.map(b => `
        <div style="padding:.7rem; border-bottom:1px solid var(--border); cursor:pointer;"
             onclick="selectBook('${escapeHtml(b.title)}')">
            <div style="font-weight:600; font-size:.9rem; color:var(--cream);">${escapeHtml(b.title)}</div>
            <div style="font-size:.8rem; color:var(--muted);">${escapeHtml(b.author || 'Unknown author')}</div>
        </div>
    `).join('');
}

function selectBook(title) {
    formBookTitle.value = title;
    // Highlight selected
    document.querySelectorAll('#bookListWrap > div').forEach(el => {
        el.style.background = el.querySelector('div').textContent.trim() === title
            ? 'rgba(201,168,76,.1)' : '';
    });
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>

<?php include '../includes/footer.php'; ?>
