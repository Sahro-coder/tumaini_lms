<?php
/**
 * Library Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pdo = getDbConnection();

// KPI metrics
$stats = [
    'total_titles'     => (int) $pdo->query('SELECT COUNT(*) FROM books')->fetchColumn(),
    'available_copies' => (int) $pdo->query('SELECT COALESCE(SUM(available_copies), 0) FROM books')->fetchColumn(),
    'active_borrowed'  => (int) $pdo->query("SELECT COUNT(*) FROM borrowings WHERE status = 'borrowed'")->fetchColumn(),
    'overdue_books'    => (int) $pdo->query("SELECT COUNT(*) FROM borrowings WHERE status = 'borrowed' AND due_date < CURDATE()")->fetchColumn(),
    'total_students'   => (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'active'")->fetchColumn(),
];

// Overdue list for quick action
$overdueStmt = $pdo->query("
    SELECT br.borrowing_id, b.book_number, b.title, s.admission_number, s.full_name AS student_name,
           s.form_class, br.borrow_date, br.due_date, DATEDIFF(CURDATE(), br.due_date) AS days_overdue
    FROM borrowings br
    INNER JOIN books b ON b.book_id = br.book_id
    INNER JOIN students s ON s.student_id = br.student_id
    WHERE br.status = 'borrowed' AND br.due_date < CURDATE()
    ORDER BY br.due_date ASC
    LIMIT 10
");
$overdueList = $overdueStmt->fetchAll();

// Recent transactions
$recentStmt = $pdo->query("
    SELECT br.borrowing_id, b.book_number, b.title, s.admission_number, s.full_name AS student_name,
           br.borrow_date, br.due_date, br.return_date, br.status
    FROM borrowings br
    INNER JOIN books b ON b.book_id = br.book_id
    INNER JOIN students s ON s.student_id = br.student_id
    ORDER BY br.created_at DESC
    LIMIT 8
");
$recentList = $recentStmt->fetchAll();

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h1>Library Dashboard</h1>
    <div class="actions">
        <a href="borrowings.php" class="btn btn-primary">Record Borrow / Return</a>
        <a href="reports.php" class="btn btn-outline">Generate Reports</a>
    </div>
</div>

<section class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-label">Book Titles</span>
        <span class="kpi-value"><?= $stats['total_titles'] ?></span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Available Copies</span>
        <span class="kpi-value"><?= $stats['available_copies'] ?></span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Currently Borrowed</span>
        <span class="kpi-value"><?= $stats['active_borrowed'] ?></span>
    </div>
    <div class="kpi-card <?= $stats['overdue_books'] > 0 ? 'kpi-danger' : '' ?>">
        <span class="kpi-label">Overdue Books</span>
        <span class="kpi-value"><?= $stats['overdue_books'] ?></span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Active Students</span>
        <span class="kpi-value"><?= $stats['total_students'] ?></span>
    </div>
</section>

<section class="card">
    <div class="card-header">
        <h2>Overdue Books Alert</h2>
        <a href="reports.php?type=overdue" class="btn btn-sm btn-outline">View Full Overdue Report</a>
    </div>
    <?php if (empty($overdueList)): ?>
        <p class="muted">No overdue books right now.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Book No.</th>
                    <th>Title</th>
                    <th>Student</th>
                    <th>Class</th>
                    <th>Due Date</th>
                    <th>Days Overdue</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($overdueList as $row): ?>
                <tr>
                    <td><?= e($row['book_number']) ?></td>
                    <td><?= e($row['title']) ?></td>
                    <td><?= e($row['student_name']) ?> (<?= e($row['admission_number']) ?>)</td>
                    <td><?= e($row['form_class']) ?></td>
                    <td><?= e($row['due_date']) ?></td>
                    <td><span class="badge badge-danger"><?= (int) $row['days_overdue'] ?> days</span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-header">
        <h2>Recent Borrowing &amp; Return Activity</h2>
        <a href="borrowings.php" class="btn btn-sm btn-outline">Manage All</a>
    </div>
    <?php if (empty($recentList)): ?>
        <p class="muted">No borrowing transactions recorded yet.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Student</th>
                    <th>Borrowed</th>
                    <th>Due Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($recentList as $row): ?>
                <?php
                $isOverdue = ($row['status'] === 'borrowed' && $row['due_date'] < date('Y-m-d'));
                $badgeClass = $row['status'] === 'returned' ? 'badge-success' : ($isOverdue ? 'badge-danger' : 'badge-warning');
                $statusLabel = $row['status'] === 'returned' ? 'Returned' : ($isOverdue ? 'Overdue' : 'Borrowed');
                ?>
                <tr>
                    <td><?= e($row['book_number']) ?> &mdash; <?= e($row['title']) ?></td>
                    <td><?= e($row['student_name']) ?> (<?= e($row['admission_number']) ?>)</td>
                    <td><?= e($row['borrow_date']) ?></td>
                    <td><?= e($row['due_date']) ?></td>
                    <td><span class="badge <?= $badgeClass ?>"><?= $statusLabel ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
