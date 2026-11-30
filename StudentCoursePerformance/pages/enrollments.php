<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Enrollments';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = post_value('action');
        if ($action === 'delete') {
            $id = require_positive_id(post_value('enrollment_id'));
            $statement = $pdo->prepare('DELETE FROM enrollments WHERE enrollment_id=:id');
            $statement->execute(['id'=>$id]);
            flash('Enrollment removed.');
            redirect('enrollments.php');
        }
        $studentId = post_value('student_id');
        $courseId = require_positive_id(post_value('course_id'));
        if ($studentId === '') {
            throw new InvalidArgumentException('Choose a student and a course.');
        }
        $statement = $pdo->prepare('INSERT INTO enrollments (student_id,course_id) VALUES (:student,:course)');
        $statement->execute(['student'=>$studentId,'course'=>$courseId]);
        flash('Student enrolled in the course.');
        redirect('enrollments.php');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        error_log($exception->getMessage());
        $error = 'Enrollment could not be saved. Check the selected records and ensure it is not a duplicate.';
    }
}
$students = $pdo->query('SELECT student_id,name FROM students ORDER BY name')->fetchAll();
$courses = $pdo->query('SELECT course_id,course_code,course_name FROM courses ORDER BY course_code')->fetchAll();
$enrollments = $pdo->query('SELECT e.enrollment_id,e.enrolled_at,s.student_id,s.name AS student_name,c.course_code,c.course_name FROM enrollments e JOIN students s ON s.student_id=e.student_id JOIN courses c ON c.course_id=e.course_id ORDER BY e.enrolled_at DESC')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><p class="eyebrow">COURSE REGISTRATION</p><h2>Enroll students in courses</h2></div><span class="count-pill"><?= count($enrollments) ?> enrollments</span></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<section class="panel form-panel wide-form"><div class="panel-heading"><div><h3>New enrollment</h3><p>A student may only be enrolled once per course.</p></div></div>
<?php if ($students && $courses): ?><form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create">
<label>Student<select name="student_id" required><option value="">Select a student</option><?php foreach($students as $student): ?><option value="<?= e($student['student_id']) ?>"><?= e($student['student_id'].' — '.$student['name']) ?></option><?php endforeach; ?></select></label>
<label>Course<select name="course_id" required><option value="">Select a course</option><?php foreach($courses as $course): ?><option value="<?= e($course['course_id']) ?>"><?= e($course['course_code'].' — '.$course['course_name']) ?></option><?php endforeach; ?></select></label>
<button class="button primary">Create enrollment</button></form>
<?php else: ?><div class="empty-state">Add at least one student and one course before creating enrollments.</div><?php endif; ?></section>
<section class="panel"><div class="panel-heading"><div><h3>Enrollment register</h3><p>All student-course registrations.</p></div></div><div class="table-wrap"><table><thead><tr><th>Student</th><th>Course</th><th>Enrolled</th><th>Action</th></tr></thead><tbody>
<?php foreach($enrollments as $row): ?><tr><td><strong><?= e($row['student_name']) ?></strong><small><?= e($row['student_id']) ?></small></td><td><strong><?= e($row['course_code']) ?></strong><small><?= e($row['course_name']) ?></small></td><td><?= e(date('M j, Y', strtotime($row['enrolled_at']))) ?></td><td><form method="post" data-confirm="Remove this enrollment and its marks?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="enrollment_id" value="<?= e($row['enrollment_id']) ?>"><button class="text-danger">Remove</button></form></td></tr><?php endforeach; ?>
<?php if(!$enrollments): ?><tr><td colspan="4" class="empty-state">No enrollments yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
