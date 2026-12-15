<?php
/**
 * Shared Page Header & Navigation Bar
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';
$user = currentUser();
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(SCHOOL_NAME) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar no-print">
    <div class="container topbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-title"><?= e(SCHOOL_NAME) ?></span>
            <span class="brand-sub">Library Management System</span>
        </a>
        <?php if (isLoggedIn()): ?>
        <nav class="main-nav" aria-label="Primary Navigation">
            <a href="index.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
            <a href="books.php" class="<?= $activeNav === 'books' ? 'active' : '' ?>">Books</a>
            <a href="students.php" class="<?= $activeNav === 'students' ? 'active' : '' ?>">Students</a>
            <a href="borrowings.php" class="<?= $activeNav === 'borrowings' ? 'active' : '' ?>">Borrow / Return</a>
            <a href="reports.php" class="<?= $activeNav === 'reports' ? 'active' : '' ?>">Reports</a>
            <a href="backup.php" class="<?= $activeNav === 'backup' ? 'active' : '' ?>">Backup</a>
        </nav>
        <div class="user-menu">
            <span class="user-name"><?= e($user['full_name']) ?></span>
            <a href="logout.php" class="btn btn-sm btn-outline">Logout</a>
        </div>
        <?php endif; ?>
    </div>
</header>

<main class="container main-content">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> no-print" role="alert">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>
