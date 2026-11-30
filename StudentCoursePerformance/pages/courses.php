<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Courses';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = post_value('action');
        $courseId = post_value('course_id') === '' && post_value('action') === 'create'
            ? 0
            : require_positive_id(post_value('course_id'));
        if ($action === 'delete') {
            $statement = $pdo->prepare('DELETE FROM courses WHERE course_id=:id');
            $statement->execute(['id'=>$courseId]);
            flash('Course deleted. Related enrollments, assessments, and marks were removed.');
            redirect('courses.php');
        }
        $code = strtoupper(post_value('course_code'));
        $name = post_value('course_name');
        $credits = filter_var(post_value('credits'), FILTER_VALIDATE_INT);
        if ($code === '' || $name === '' || $credits === false || $credits < 1 || $credits > 12) {
            throw new InvalidArgumentException('Enter a course code, course name, and credits between 1 and 12.');
        }
        if ($action === 'update') {
            $statement = $pdo->prepare('UPDATE courses SET course_code=:code,course_name=:name,credits=:credits WHERE course_id=:id');
            $parameters = ['id'=>$courseId,'code'=>$code,'name'=>$name,'credits'=>$credits];
        } else {
            $statement = $pdo->prepare('INSERT INTO courses (course_code,course_name,credits) VALUES (:code,:name,:credits)');
            $parameters = ['code'=>$code,'name'=>$name,'credits'=>$credits];
        }
        $statement->execute($parameters);
        flash($action === 'update' ? 'Course updated.' : 'Course created.');
        redirect('courses.php');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = 'Could not save this course. Course codes must be unique.';
    }
}
$editing = null;
if (isset($_GET['edit']) && is_scalar($_GET['edit'])) {
    $statement=$pdo->prepare('SELECT * FROM courses WHERE course_id=:id');
    $statement->execute(['id'=>(int)$_GET['edit']]);
    $editing=$statement->fetch() ?: null;
}
$courses=$pdo->query('SELECT c.*,COUNT(DISTINCT e.enrollment_id) AS student_count,COUNT(DISTINCT a.assessment_id) AS assessment_count FROM courses c LEFT JOIN enrollments e ON e.course_id=c.course_id LEFT JOIN assessments a ON a.course_id=c.course_id GROUP BY c.course_id ORDER BY c.course_code')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><p class="eyebrow">CURRICULUM</p><h2>Manage courses</h2></div><span class="count-pill"><?= count($courses) ?> courses</span></div>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="content-grid">
<section class="panel form-panel"><div class="panel-heading"><div><h3><?= $editing?'Edit course':'Add a course' ?></h3><p>Organize your academic catalog.</p></div></div>
<form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $editing?'update':'create' ?>"><input type="hidden" name="course_id" value="<?= e($editing['course_id']??'') ?>">
<label>Course code<input name="course_code" maxlength="20" required value="<?= e($editing['course_code']??'') ?>" placeholder="e.g. CS204"></label>
<label>Course name<input name="course_name" maxlength="150" required value="<?= e($editing['course_name']??'') ?>"></label>
<label>Credits<input type="number" name="credits" min="1" max="12" required value="<?= e($editing['credits']??'') ?>"></label>
<button class="button primary"><?= $editing?'Save changes':'Add course' ?></button><?php if($editing): ?><a class="button secondary" href="courses.php">Cancel edit</a><?php endif; ?></form></section>
<section class="panel"><div class="panel-heading"><div><h3>Course catalog</h3><p>Course enrollment and assessment totals.</p></div></div><div class="table-wrap"><table><thead><tr><th>Course</th><th>Credits</th><th>Students</th><th>Assessments</th><th>Actions</th></tr></thead><tbody>
<?php foreach($courses as $course): ?><tr><td><strong><?= e($course['course_name']) ?></strong><small><?= e($course['course_code']) ?></small></td><td><?= e($course['credits']) ?></td><td><?= e($course['student_count']) ?></td><td><?= e($course['assessment_count']) ?></td><td class="actions"><a href="?edit=<?= e($course['course_id']) ?>">Edit</a><form method="post" data-confirm="Delete this course and all related data?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="course_id" value="<?= e($course['course_id']) ?>"><button class="text-danger">Delete</button></form></td></tr><?php endforeach; ?>
<?php if(!$courses): ?><tr><td colspan="5" class="empty-state">No courses have been created.</td></tr><?php endif; ?></tbody></table></div></section></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
