<?php
/**
 * Library Reports Module
 * Generates Available, Borrowed, Returned, and Overdue book reports
 * with Print and CSV export support for the Deputy Principal & Principal.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pdo = getDbConnection();
$type = (string) ($_GET['type'] ?? 'available');
$allowedTypes = ['available', 'borrowed', 'returned', 'overdue'];
if (!in_array($type, $allowedTypes, true)) {
    $type = 'available';
}

$reportTitle = '';
$headers = [];
$rows = [];

switch ($type) {
    case 'available':
        $reportTitle = 'Available Books Report';
        $headers = ['Book Number', 'Title', 'Author', 'Subject', 'Shelf', 'Available Copies', 'Total Copies'];
        $rows = $pdo->query("
            SELECT book_number, title, author, subject, COALESCE(shelf_location, '-') AS shelf_location,
                   available_copies, total_copies
            FROM books
            WHERE available_copies > 0
            ORDER BY title ASC
        ")->fetchAll(PDO::FETCH_NUM);
        break;

    case 'borrowed':
        $reportTitle = 'Currently Borrowed Books Report';
        $headers = ['Book Number', 'Title', 'Admission No.', 'Student Name', 'Class', 'Borrow Date', 'Due Date'];
        $rows = $pdo->query("
            SELECT b.book_number, b.title, s.admission_number, s.full_name, s.form_class, br.borrow_date, br.due_date
            FROM borrowings br
            INNER JOIN books b ON b.book_id = br.book_id
            INNER JOIN students s ON s.student_id = br.student_id
            WHERE br.status = 'borrowed'
            ORDER BY br.due_date ASC
        ")->fetchAll(PDO::FETCH_NUM);
        break;

    case 'returned':
        $reportTitle = 'Returned Books Report';
        $headers = ['Book Number', 'Title', 'Admission No.', 'Student Name', 'Class', 'Borrow Date', 'Return Date'];
        $rows = $pdo->query("
            SELECT b.book_number, b.title, s.admission_number, s.full_name, s.form_class, br.borrow_date, br.return_date
            FROM borrowings br
            INNER JOIN books b ON b.book_id = br.book_id
            INNER JOIN students s ON s.student_id = br.student_id
            WHERE br.status = 'returned'
            ORDER BY br.return_date DESC
        ")->fetchAll(PDO::FETCH_NUM);
        break;

    case 'overdue':
        $reportTitle = 'Overdue Books Report';
        $headers = ['Book Number', 'Title', 'Admission No.', 'Student Name', 'Class', 'Borrow Date', 'Due Date', 'Days Overdue'];
        $rows = $pdo->query("
            SELECT b.book_number, b.title, s.admission_number, s.full_name, s.form_class,
                   br.borrow_date, br.due_date, DATEDIFF(CURDATE(), br.due_date) AS days_overdue
            FROM borrowings br
            INNER JOIN books b ON b.book_id = br.book_id
            INNER JOIN students s ON s.student_id = br.student_id
            WHERE br.status = 'borrowed' AND br.due_date < CURDATE()
            ORDER BY br.due_date ASC
        ")->fetchAll(PDO::FETCH_NUM);
        break;
}

// Handle CSV Export
if (($_GET['export'] ?? '') === 'csv') {
    $filename = 'tumaini_lms_' . $type . '_report_' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

$pageTitle = 'Reports';
$activeNav = 'reports';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header no-print">
    <h1>Library Reports</h1>
    <div class="actions">
        <a href="reports.php?type=<?= e($type) ?>&export=csv" class="btn btn-outline">Export CSV</a>
        <button type="button" class="btn btn-primary" onclick="window.print()">Print Report</button>
    </div>
</div>

<div class="tabs no-print" style="margin-bottom: 1rem;">
    <a href="reports.php?type=available" class="tab <?= $type === 'available' ? 'active' : '' ?>">Available Books</a>
    <a href="reports.php?type=borrowed" class="tab <?= $type === 'borrowed' ? 'active' : '' ?>">Borrowed Books</a>
    <a href="reports.php?type=returned" class="tab <?= $type === 'returned' ? 'active' : '' ?>">Returned Books</a>
    <a href="reports.php?type=overdue" class="tab <?= $type === 'overdue' ? 'active' : '' ?>">Overdue Books</a>
</div>

<section class="card">
    <div class="report-banner">
        <h2><?= e(SCHOOL_NAME) ?></h2>
        <p><?= e($reportTitle) ?> &mdash; Generated on <?= date('d M Y, H:i') ?> by <?= e($_SESSION['full_name']) ?></p>
    </div>

    <?php if (empty($rows)): ?>
        <p class="muted">No records available for this report.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <?php foreach ($headers as $h): ?>
                        <th><?= e($h) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php foreach ($r as $cell): ?>
                        <td><?= e((string) $cell) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted" style="margin-top: 1rem;">Total records: <?= count($rows) ?></p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
