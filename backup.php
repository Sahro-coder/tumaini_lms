<?php
/**
 * Database Backup Utility
 * Generates a downloadable .sql backup directly via PDO (works on any XAMPP setup).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $pdo = getDbConnection();
    $tables = ['users', 'books', 'students', 'borrowings'];

    $sqlDump  = "-- Tumaini Girls Secondary School Library Management System Backup\n";
    $sqlDump .= "-- Generated: " . date('Y-m-d H:i:s') . " (Africa/Nairobi)\n\n";
    $sqlDump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(PDO::FETCH_NUM);
        $sqlDump .= "DROP TABLE IF EXISTS `{$table}`;\n";
        $sqlDump .= $createRow[1] . ";\n\n";

        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $cols = array_map(static fn($c) => "`{$c}`", array_keys($row));
            $vals = array_map(static function ($v) use ($pdo) {
                return $v === null ? 'NULL' : $pdo->quote((string) $v);
            }, array_values($row));
            $sqlDump .= "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
        }
        $sqlDump .= "\n";
    }

    $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";

    $filename = 'tumaini_lms_backup_' . date('Y-m-d_His') . '.sql';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($sqlDump));
    echo $sqlDump;
    exit;
}

$pageTitle = 'Database Backup';
$activeNav = 'backup';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h1>Database Backup &amp; Data Protection</h1>
</div>

<section class="card">
    <h2>Download Full SQL Backup</h2>
    <p>Create a complete SQL backup of all library records (users, books, students, and borrowing transactions). Store backups regularly on an external drive or secure school storage.</p>
    <form method="post" action="backup.php" style="margin-top: 1rem;">
        <?= csrfField() ?>
        <button type="submit" class="btn btn-primary">Download SQL Backup (.sql)</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
