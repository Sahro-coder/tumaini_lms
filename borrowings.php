<?php
/**
 * Borrowing, Returning, and Due-Date / Overdue Management
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pdo = getDbConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'borrow') {
        $bookId     = (int) ($_POST['book_id'] ?? 0);
        $studentId  = (int) ($_POST['student_id'] ?? 0);
        $borrowDate = trim((string) ($_POST['borrow_date'] ?? date('Y-m-d')));
        $dueDate    = trim((string) ($_POST['due_date'] ?? date('Y-m-d', strtotime('+' . DEFAULT_LOAN_DAYS . ' days'))));
        $remarks    = trim((string) ($_POST['remarks'] ?? ''));

        if ($bookId <= 0)    $errors[] = 'Please select a valid book.';
        if ($studentId <= 0) $errors[] = 'Please select a valid student.';
        if ($borrowDate === '' || $dueDate === '') {
            $errors[] = 'Borrow date and expected return date are required.';
        } elseif ($dueDate < $borrowDate) {
            $errors[] = 'Expected return date cannot be earlier than the borrow date.';
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                // Lock book row to prevent race conditions
                $bookStmt = $pdo->prepare('SELECT book_id, title, available_copies FROM books WHERE book_id = ? FOR UPDATE');
                $bookStmt->execute([$bookId]);
                $book = $bookStmt->fetch();

                $studentStmt = $pdo->prepare("SELECT student_id, full_name FROM students WHERE student_id = ? AND status = 'active'");
                $studentStmt->execute([$studentId]);
                $student = $studentStmt->fetch();

                if (!$book) {
                    throw new RuntimeException('Selected book does not exist.');
                }
                if ((int) $book['available_copies'] < 1) {
                    throw new RuntimeException('No copies of "' . $book['title'] . '" are currently available.');
                }
                if (!$student) {
                    throw new RuntimeException('Selected student is not active.');
                }

                // Prevent duplicate active loan of the same book by the same student
                $dupStmt = $pdo->prepare("SELECT COUNT(*) FROM borrowings WHERE book_id = ? AND student_id = ? AND status = 'borrowed'");
                $dupStmt->execute([$bookId, $studentId]);
                if ((int) $dupStmt->fetchColumn() > 0) {
                    throw new RuntimeException($student['full_name'] . ' already has an unreturned copy of this book.');
                }

                $insertStmt = $pdo->prepare("
                    INSERT INTO borrowings (book_id, student_id, issued_by, borrow_date, due_date, status, remarks)
                    VALUES (?, ?, ?, ?, ?, 'borrowed', ?)
                ");
                $insertStmt->execute([
                    $bookId, $studentId, (int) $_SESSION['user_id'], $borrowDate, $dueDate, $remarks ?: null
                ]);

                $updateBook = $pdo->prepare('UPDATE books SET available_copies = available_copies - 1 WHERE book_id = ?');
                $updateBook->execute([$bookId]);

                $pdo->commit();
                setFlash('success', 'Book issued to ' . $student['full_name'] . ' (due ' . $dueDate . ').');
                redirect('borrowings.php');
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = $e->getMessage();
            }
        }
    } elseif ($action === 'return') {
        $borrowingId = (int) ($_POST['borrowing_id'] ?? 0);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT borrowing_id, book_id, status FROM borrowings WHERE borrowing_id = ? FOR UPDATE");
            $stmt->execute([$borrowingId]);
            $loan = $stmt->fetch();

            if (!$loan || $loan['status'] !== 'borrowed') {
                throw new RuntimeException('Transaction not found or already returned.');
            }

            $updLoan = $pdo->prepare("UPDATE borrowings SET status = 'returned', return_date = CURDATE() WHERE borrowing_id = ?");
            $updLoan->execute([$borrowingId]);

            $updBook = $pdo->prepare('UPDATE books SET available_copies = LEAST(total_copies, available_copies + 1) WHERE book_id = ?');
            $updBook->execute([(int) $loan['book_id']]);

            $pdo->commit();
            setFlash('success', 'Book return recorded successfully.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('danger', $e->getMessage());
        }
        redirect('borrowings.php');
    }
}

// Dropdown options
$availableBooks = $pdo->query('SELECT book_id, book_number, title, available_copies FROM books WHERE available_copies > 0 ORDER BY title ASC')->fetchAll();
$activeStudents = $pdo->query("SELECT student_id, admission_number, full_name, form_class FROM students WHERE status = 'active' ORDER BY full_name ASC")->fetchAll();

// Filter transactions
$filter = (string) ($_GET['filter'] ?? 'all');
$search = trim((string) ($_GET['q'] ?? ''));

$where = [];
$params = [];
if ($filter === 'borrowed') {
    $where[] = "br.status = 'borrowed'";
} elseif ($filter === 'overdue') {
    $where[] = "br.status = 'borrowed' AND br.due_date < CURDATE()";
} elseif ($filter === 'returned') {
    $where[] = "br.status = 'returned'";
}
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(b.book_number LIKE ? OR b.title LIKE ? OR s.admission_number LIKE ? OR s.full_name LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}

$sql = "
    SELECT br.*, b.book_number, b.title, s.admission_number, s.full_name AS student_name, s.form_class
    FROM borrowings br
    INNER JOIN books b ON b.book_id = br.book_id
    INNER JOIN students s ON s.student_id = br.student_id
";
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY br.status ASC, br.due_date ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

$pageTitle = 'Borrow & Return';
$activeNav = 'borrowings';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h1>Borrowing &amp; Returning</h1>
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
    <h2>Issue a Book</h2>
    <form method="post" action="borrowings.php" class="form-grid">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="borrow">

        <div class="form-group">
            <label for="book_id">Book (Available Only) *</label>
            <select id="book_id" name="book_id" required>
                <option value="">-- Select Book --</option>
                <?php foreach ($availableBooks as $b): ?>
                    <option value="<?= (int) $b['book_id'] ?>">
                        <?= e($b['book_number']) ?> &mdash; <?= e($b['title']) ?> (<?= (int) $b['available_copies'] ?> avail.)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="student_id">Student *</label>
            <select id="student_id" name="student_id" required>
                <option value="">-- Select Student --</option>
                <?php foreach ($activeStudents as $st): ?>
                    <option value="<?= (int) $st['student_id'] ?>">
                        <?= e($st['admission_number']) ?> &mdash; <?= e($st['full_name']) ?> (<?= e($st['form_class']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="borrow_date">Borrow Date *</label>
            <input type="date" id="borrow_date" name="borrow_date" required value="<?= date('Y-m-d') ?>">
        </div>

        <div class="form-group">
            <label for="due_date">Expected Return Date *</label>
            <input type="date" id="due_date" name="due_date" required value="<?= date('Y-m-d', strtotime('+' . DEFAULT_LOAN_DAYS . ' days')) ?>">
        </div>

        <div class="form-group">
            <label for="remarks">Remarks</label>
            <input type="text" id="remarks" name="remarks" placeholder="Optional condition note">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Record Borrowing</button>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-header">
        <h2>Borrowing Records (<?= count($transactions) ?>)</h2>
        <div class="filter-bar">
            <div class="tabs">
                <a href="borrowings.php?filter=all" class="tab <?= $filter === 'all' ? 'active' : '' ?>">All</a>
                <a href="borrowings.php?filter=borrowed" class="tab <?= $filter === 'borrowed' ? 'active' : '' ?>">Borrowed</a>
                <a href="borrowings.php?filter=overdue" class="tab <?= $filter === 'overdue' ? 'active' : '' ?>">Overdue</a>
                <a href="borrowings.php?filter=returned" class="tab <?= $filter === 'returned' ? 'active' : '' ?>">Returned</a>
            </div>
            <form method="get" action="borrowings.php" class="search-form">
                <input type="hidden" name="filter" value="<?= e($filter) ?>">
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search book or student">
                <button type="submit" class="btn btn-sm btn-primary">Search</button>
            </form>
        </div>
    </div>

    <?php if (empty($transactions)): ?>
        <p class="muted">No matching transactions found.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Student</th>
                    <th>Borrowed</th>
                    <th>Due Date</th>
                    <th>Returned</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($transactions as $t): ?>
                <?php
                $isOverdue = ($t['status'] === 'borrowed' && $t['due_date'] < date('Y-m-d'));
                $badgeClass = $t['status'] === 'returned' ? 'badge-success' : ($isOverdue ? 'badge-danger' : 'badge-warning');
                $statusText = $t['status'] === 'returned' ? 'Returned' : ($isOverdue ? 'Overdue' : 'Borrowed');
                ?>
                <tr>
                    <td><?= e($t['book_number']) ?> &mdash; <?= e($t['title']) ?></td>
                    <td><?= e($t['student_name']) ?> (<?= e($t['admission_number']) ?>)</td>
                    <td><?= e($t['borrow_date']) ?></td>
                    <td><?= e($t['due_date']) ?></td>
                    <td><?= e($t['return_date'] ?? '-') ?></td>
                    <td><span class="badge <?= $badgeClass ?>"><?= $statusText ?></span></td>
                    <td>
                        <?php if ($t['status'] === 'borrowed'): ?>
                            <form method="post" action="borrowings.php" class="inline-form" data-confirm="Mark this book as returned?">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="return">
                                <input type="hidden" name="borrowing_id" value="<?= (int) $t['borrowing_id'] ?>">
                                <button type="submit" class="btn btn-sm btn-primary">Mark Returned</button>
                            </form>
                        <?php else: ?>
                            <span class="muted">Completed</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
