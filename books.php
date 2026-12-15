<?php
/**
 * Book Management Module (Add, View, Update, Delete, Search)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pdo = getDbConnection();
$errors = [];

// Handle POST actions (create, update, delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $bookId          = (int) ($_POST['book_id'] ?? 0);
        $bookNumber      = trim((string) ($_POST['book_number'] ?? ''));
        $isbn            = trim((string) ($_POST['isbn'] ?? ''));
        $title           = trim((string) ($_POST['title'] ?? ''));
        $author          = trim((string) ($_POST['author'] ?? ''));
        $subject         = trim((string) ($_POST['subject'] ?? ''));
        $publisher       = trim((string) ($_POST['publisher'] ?? ''));
        $publicationYear = trim((string) ($_POST['publication_year'] ?? ''));
        $totalCopies     = (int) ($_POST['total_copies'] ?? 0);
        $shelfLocation   = trim((string) ($_POST['shelf_location'] ?? ''));

        // Input validation
        if ($bookNumber === '') $errors[] = 'Book number is required.';
        if ($title === '')      $errors[] = 'Book title is required.';
        if ($author === '')     $errors[] = 'Author name is required.';
        if ($subject === '')    $errors[] = 'Subject / category is required.';
        if ($totalCopies < 1)   $errors[] = 'Total copies must be at least 1.';
        if ($publicationYear !== '' && (!ctype_digit($publicationYear) || (int)$publicationYear < 1900 || (int)$publicationYear > (int)date('Y') + 1)) {
            $errors[] = 'Publication year must be a valid four-digit year.';
        }

        if (empty($errors)) {
            $yearVal = $publicationYear !== '' ? (int) $publicationYear : null;

            try {
                if ($bookId > 0) {
                    // Ensure total_copies is not less than currently borrowed count
                    $borrowedStmt = $pdo->prepare("SELECT COUNT(*) FROM borrowings WHERE book_id = ? AND status = 'borrowed'");
                    $borrowedStmt->execute([$bookId]);
                    $borrowedCount = (int) $borrowedStmt->fetchColumn();

                    if ($totalCopies < $borrowedCount) {
                        $errors[] = "Total copies cannot be less than the {$borrowedCount} copy/copies currently borrowed.";
                    } else {
                        $availableCopies = $totalCopies - $borrowedCount;
                        $stmt = $pdo->prepare("
                            UPDATE books
                            SET book_number = ?, isbn = ?, title = ?, author = ?, subject = ?,
                                publisher = ?, publication_year = ?, total_copies = ?, available_copies = ?, shelf_location = ?
                            WHERE book_id = ?
                        ");
                        $stmt->execute([
                            $bookNumber, $isbn ?: null, $title, $author, $subject,
                            $publisher ?: null, $yearVal, $totalCopies, $availableCopies, $shelfLocation ?: null, $bookId
                        ]);
                        setFlash('success', 'Book record updated successfully.');
                        redirect('books.php');
                    }
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO books (book_number, isbn, title, author, subject, publisher, publication_year, total_copies, available_copies, shelf_location)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $bookNumber, $isbn ?: null, $title, $author, $subject,
                        $publisher ?: null, $yearVal, $totalCopies, $totalCopies, $shelfLocation ?: null
                    ]);
                    setFlash('success', 'New book registered successfully.');
                    redirect('books.php');
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'A book with this Book Number already exists.';
                } else {
                    throw $e;
                }
            }
        }
    } elseif ($action === 'delete') {
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $activeStmt = $pdo->prepare("SELECT COUNT(*) FROM borrowings WHERE book_id = ? AND status = 'borrowed'");
        $activeStmt->execute([$bookId]);

        if ((int) $activeStmt->fetchColumn() > 0) {
            setFlash('danger', 'Cannot delete a book that currently has unreturned copies.');
        } else {
            $delStmt = $pdo->prepare('DELETE FROM books WHERE book_id = ?');
            $delStmt->execute([$bookId]);
            setFlash('success', 'Book record deleted.');
        }
        redirect('books.php');
    }
}

// Edit mode lookup
$editBook = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM books WHERE book_id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editBook = $stmt->fetch() ?: null;
}

// Search & list books
$search = trim((string) ($_GET['q'] ?? ''));
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $pdo->prepare("
        SELECT * FROM books
        WHERE book_number LIKE ? OR title LIKE ? OR author LIKE ? OR subject LIKE ? OR isbn LIKE ?
        ORDER BY title ASC
    ");
    $stmt->execute([$like, $like, $like, $like, $like]);
    $books = $stmt->fetchAll();
} else {
    $books = $pdo->query('SELECT * FROM books ORDER BY title ASC')->fetchAll();
}

$pageTitle = 'Books';
$activeNav = 'books';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h1>Book Management</h1>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <ul>
        <?php foreach ($errors as $err): ?>
            <li><?= e($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<section class="card">
    <h2><?= $editBook ? 'Edit Book Record' : 'Register New Book' ?></h2>
    <form method="post" action="books.php" class="form-grid">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="book_id" value="<?= (int) ($editBook['book_id'] ?? 0) ?>">

        <div class="form-group">
            <label for="book_number">Book Number *</label>
            <input type="text" id="book_number" name="book_number" required placeholder="e.g. TGSS-BK-001"
                   value="<?= e($editBook['book_number'] ?? ($_POST['book_number'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="isbn">ISBN</label>
            <input type="text" id="isbn" name="isbn" placeholder="Optional"
                   value="<?= e($editBook['isbn'] ?? ($_POST['isbn'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="title">Title *</label>
            <input type="text" id="title" name="title" required
                   value="<?= e($editBook['title'] ?? ($_POST['title'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="author">Author *</label>
            <input type="text" id="author" name="author" required
                   value="<?= e($editBook['author'] ?? ($_POST['author'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="subject">Subject *</label>
            <input type="text" id="subject" name="subject" required placeholder="e.g. Mathematics, Biology, Literature"
                   value="<?= e($editBook['subject'] ?? ($_POST['subject'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="publisher">Publisher</label>
            <input type="text" id="publisher" name="publisher"
                   value="<?= e($editBook['publisher'] ?? ($_POST['publisher'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="publication_year">Publication Year</label>
            <input type="number" id="publication_year" name="publication_year" min="1900" max="<?= (int)date('Y') + 1 ?>"
                   value="<?= e((string) ($editBook['publication_year'] ?? ($_POST['publication_year'] ?? ''))) ?>">
        </div>
        <div class="form-group">
            <label for="total_copies">Total Copies *</label>
            <input type="number" id="total_copies" name="total_copies" min="1" required
                   value="<?= e((string) ($editBook['total_copies'] ?? ($_POST['total_copies'] ?? '1'))) ?>">
        </div>
        <div class="form-group">
            <label for="shelf_location">Shelf Location</label>
            <input type="text" id="shelf_location" name="shelf_location" placeholder="e.g. Shelf A-2"
                   value="<?= e($editBook['shelf_location'] ?? ($_POST['shelf_location'] ?? '')) ?>">
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editBook ? 'Update Book' : 'Save Book' ?></button>
            <?php if ($editBook): ?>
                <a href="books.php" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-header">
        <h2>Book Catalogue (<?= count($books) ?>)</h2>
        <form method="get" action="books.php" class="search-form">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search title, author, subject, or book no.">
            <button type="submit" class="btn btn-sm btn-primary">Search</button>
            <?php if ($search !== ''): ?>
                <a href="books.php" class="btn btn-sm btn-outline">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($books)): ?>
        <p class="muted">No matching books found.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Book No.</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Subject</th>
                    <th>Shelf</th>
                    <th>Availability</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($books as $b): ?>
                <tr>
                    <td><?= e($b['book_number']) ?></td>
                    <td><strong><?= e($b['title']) ?></strong></td>
                    <td><?= e($b['author']) ?></td>
                    <td><?= e($b['subject']) ?></td>
                    <td><?= e($b['shelf_location'] ?? '-') ?></td>
                    <td>
                        <?php $avail = (int) $b['available_copies']; $total = (int) $b['total_copies']; ?>
                        <span class="badge <?= $avail > 0 ? 'badge-success' : 'badge-danger' ?>">
                            <?= $avail ?> / <?= $total ?> available
                        </span>
                    </td>
                    <td class="row-actions">
                        <a href="books.php?edit=<?= (int) $b['book_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <form method="post" action="books.php" class="inline-form" data-confirm="Delete this book record?">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="book_id" value="<?= (int) $b['book_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
