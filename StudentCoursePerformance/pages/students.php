<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Students';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = post_value('action');
        $studentId = post_value('student_id');
        if ($action === 'delete') {
            $statement = $pdo->prepare('DELETE FROM students WHERE student_id = :id');
            $statement->execute(['id' => $studentId]);
            flash('Student record deleted.');
            redirect('students.php');
        }
        $name = post_value('name');
        $email = post_value('email');
        $department = post_value('department');
        $semester = filter_var(post_value('semester'), FILTER_VALIDATE_INT);
        if ($studentId === '' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || $department === '' || $semester === false || $semester < 1 || $semester > 12) {
            throw new InvalidArgumentException('Enter a valid ID, name, email, department, and semester (1-12).');
        }
        if ($action === 'update') {
            $statement = $pdo->prepare('UPDATE students SET name=:name,email=:email,department=:department,semester=:semester WHERE student_id=:id');
        } else {
            $statement = $pdo->prepare('INSERT INTO students (student_id,name,email,department,semester) VALUES (:id,:name,:email,:department,:semester)');
        }
        $statement->execute(['id'=>$studentId,'name'=>$name,'email'=>$email,'department'=>$department,'semester'=>$semester]);
        flash($action === 'update' ? 'Student details updated.' : 'Student added successfully.');
        redirect('students.php');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = 'Could not save this student. Check that the student ID and email are unique.';
    }
}

$editing = null;
if (isset($_GET['edit']) && is_string($_GET['edit'])) {
    $statement = $pdo->prepare('SELECT * FROM students WHERE student_id=:id');
    $statement->execute(['id' => $_GET['edit']]);
    $editing = $statement->fetch() ?: null;
}
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$statement = $pdo->prepare('SELECT * FROM students WHERE name LIKE :name OR student_id LIKE :student_id OR email LIKE :email OR department LIKE :department ORDER BY created_at DESC');
$searchPattern = '%' . $search . '%';
$statement->execute([
    'name' => $searchPattern,
    'student_id' => $searchPattern,
    'email' => $searchPattern,
    'department' => $searchPattern,
]);
$students = $statement->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><p class="eyebrow">STUDENT DIRECTORY</p><h2>Manage student records</h2></div><span class="count-pill"><?= count($students) ?> records</span></div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="content-grid">
    <section class="panel form-panel">
        <div class="panel-heading"><div><h3><?= $editing ? 'Edit student' : 'Add a student' ?></h3><p>Keep contact and semester details up to date.</p></div></div>
        <form method="post" class="stack-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="<?= $editing ? 'update' : 'create' ?>">
            <label>Student ID<input name="student_id" maxlength="20" required value="<?= e($editing['student_id'] ?? '') ?>" <?= $editing ? 'readonly' : '' ?> placeholder="e.g. STU004"></label>
            <label>Full name<input name="name" maxlength="120" required value="<?= e($editing['name'] ?? '') ?>"></label>
            <label>Email address<input type="email" name="email" maxlength="190" required value="<?= e($editing['email'] ?? '') ?>"></label>
            <label>Department<input name="department" maxlength="100" required value="<?= e($editing['department'] ?? '') ?>"></label>
            <label>Semester<input type="number" name="semester" min="1" max="12" required value="<?= e($editing['semester'] ?? '') ?>"></label>
            <button class="button primary" type="submit"><?= $editing ? 'Save changes' : 'Add student' ?></button>
            <?php if ($editing): ?><a class="button secondary" href="students.php">Cancel edit</a><?php endif; ?>
        </form>
    </section>
    <section class="panel">
        <div class="panel-heading"><div><h3>Student directory</h3><p>Search by name, ID, email, or department.</p></div></div>
        <form class="search-form" method="get"><input name="q" value="<?= e($search) ?>" placeholder="Search students..."><button class="button secondary">Search</button></form>
        <div class="table-wrap"><table><thead><tr><th>Student</th><th>Department</th><th>Semester</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($students as $student): ?><tr>
            <td><strong><?= e($student['name']) ?></strong><small><?= e($student['student_id']) ?> · <?= e($student['email']) ?></small></td>
            <td><?= e($student['department']) ?></td><td><?= e($student['semester']) ?></td>
            <td class="actions"><a href="?edit=<?= rawurlencode($student['student_id']) ?>">Edit</a>
                <form method="post" data-confirm="Delete this student and their related records?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="student_id" value="<?= e($student['student_id']) ?>"><button class="text-danger" type="submit">Delete</button></form></td>
        </tr><?php endforeach; ?>
        <?php if (!$students): ?><tr><td class="empty-state" colspan="4">No student records found.</td></tr><?php endif; ?>
        </tbody></table></div>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
