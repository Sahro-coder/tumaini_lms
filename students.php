<?php
/**
 * Student Management Module (Register, Update, Search, Status)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pdo = getDbConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $studentId       = (int) ($_POST['student_id'] ?? 0);
        $admissionNumber = trim((string) ($_POST['admission_number'] ?? ''));
        $fullName        = trim((string) ($_POST['full_name'] ?? ''));
        $formClass       = trim((string) ($_POST['form_class'] ?? ''));
        $stream          = trim((string) ($_POST['stream'] ?? ''));
        $status          = (string) ($_POST['status'] ?? 'active');

        $allowedStatuses = ['active', 'graduated', 'transferred'];
        if ($admissionNumber === '') $errors[] = 'Admission number is required.';
        if ($fullName === '')        $errors[] = 'Student full name is required.';
        if ($formClass === '')       $errors[] = 'Form / Class is required.';
        if (!in_array($status, $allowedStatuses, true)) $errors[] = 'Invalid student status.';

        if (empty($errors)) {
            try {
                if ($studentId > 0) {
                    $stmt = $pdo->prepare("
                        UPDATE students
                        SET admission_number = ?, full_name = ?, form_class = ?, stream = ?, status = ?
                        WHERE student_id = ?
                    ");
                    $stmt->execute([$admissionNumber, $fullName, $formClass, $stream ?: null, $status, $studentId]);
                    setFlash('success', 'Student record updated.');
                } else {
                    $stmt = $pdo->prepare("
                        INSERT INTO students (admission_number, full_name, form_class, stream, status)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$admissionNumber, $fullName, $formClass, $stream ?: null, $status]);
                    setFlash('success', 'Student registered successfully.');
                }
                redirect('students.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'A student with this Admission Number already exists.';
                } else {
                    throw $e;
                }
            }
        }
    }
}

$editStudent = null;
if (isset($_GET['edit']) && ctype_digit((string) $_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE student_id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editStudent = $stmt->fetch() ?: null;
}

$search = trim((string) ($_GET['q'] ?? ''));
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $pdo->prepare("
        SELECT s.*,
               (SELECT COUNT(*) FROM borrowings br WHERE br.student_id = s.student_id AND br.status = 'borrowed') AS active_loans
        FROM students s
        WHERE s.admission_number LIKE ? OR s.full_name LIKE ? OR s.form_class LIKE ?
        ORDER BY s.full_name ASC
    ");
    $stmt->execute([$like, $like, $like]);
    $students = $stmt->fetchAll();
} else {
    $students = $pdo->query("
        SELECT s.*,
               (SELECT COUNT(*) FROM borrowings br WHERE br.student_id = s.student_id AND br.status = 'borrowed') AS active_loans
        FROM students s
        ORDER BY s.full_name ASC
    ")->fetchAll();
}

$pageTitle = 'Students';
$activeNav = 'students';
require __DIR__ . '/includes/header.php';
?>
<div class="page-header">
    <h1>Student Management</h1>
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
    <h2><?= $editStudent ? 'Edit Student Record' : 'Register New Student' ?></h2>
    <form method="post" action="students.php" class="form-grid">
        <?= csrfField() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="student_id" value="<?= (int) ($editStudent['student_id'] ?? 0) ?>">

        <div class="form-group">
            <label for="admission_number">Admission Number *</label>
            <input type="text" id="admission_number" name="admission_number" required placeholder="e.g. ADM-2026-001"
                   value="<?= e($editStudent['admission_number'] ?? ($_POST['admission_number'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="full_name">Full Name *</label>
            <input type="text" id="full_name" name="full_name" required
                   value="<?= e($editStudent['full_name'] ?? ($_POST['full_name'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="form_class">Form / Class *</label>
            <select id="form_class" name="form_class" required>
                <?php
                $selectedForm = $editStudent['form_class'] ?? ($_POST['form_class'] ?? '');
                foreach (['Form 1', 'Form 2', 'Form 3', 'Form 4'] as $formOpt):
                ?>
                    <option value="<?= e($formOpt) ?>" <?= $selectedForm === $formOpt ? 'selected' : '' ?>><?= e($formOpt) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="stream">Stream</label>
            <input type="text" id="stream" name="stream" placeholder="e.g. East, West, North"
                   value="<?= e($editStudent['stream'] ?? ($_POST['stream'] ?? '')) ?>">
        </div>
        <div class="form-group">
            <label for="status">Status *</label>
            <select id="status" name="status" required>
                <?php
                $selectedStatus = $editStudent['status'] ?? ($_POST['status'] ?? 'active');
                foreach (['active' => 'Active', 'graduated' => 'Graduated', 'transferred' => 'Transferred'] as $val => $label):
                ?>
                    <option value="<?= e($val) ?>" <?= $selectedStatus === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $editStudent ? 'Update Student' : 'Register Student' ?></button>
            <?php if ($editStudent): ?>
                <a href="students.php" class="btn btn-outline">Cancel</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-header">
        <h2>Registered Students (<?= count($students) ?>)</h2>
        <form method="get" action="students.php" class="search-form">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search name, admission no., or class">
            <button type="submit" class="btn btn-sm btn-primary">Search</button>
            <?php if ($search !== ''): ?>
                <a href="students.php" class="btn btn-sm btn-outline">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($students)): ?>
        <p class="muted">No student records found.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Admission No.</th>
                    <th>Full Name</th>
                    <th>Form / Stream</th>
                    <th>Status</th>
                    <th>Active Loans</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $st): ?>
                <tr>
                    <td><?= e($st['admission_number']) ?></td>
                    <td><strong><?= e($st['full_name']) ?></strong></td>
                    <td><?= e($st['form_class']) ?><?= !empty($st['stream']) ? ' - ' . e($st['stream']) : '' ?></td>
                    <td><span class="badge <?= $st['status'] === 'active' ? 'badge-success' : 'badge-muted' ?>"><?= e(ucfirst($st['status'])) ?></span></td>
                    <td><?= (int) $st['active_loans'] ?></td>
                    <td>
                        <a href="students.php?edit=<?= (int) $st['student_id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
