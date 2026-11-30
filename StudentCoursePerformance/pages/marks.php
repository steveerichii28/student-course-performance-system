<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Marks entry';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $enrollmentId=require_positive_id(post_value('enrollment_id'));
        $assessmentId=require_positive_id(post_value('assessment_id'));
        $value=post_value('obtained_marks');
        if(!is_numeric($value) || (float)$value<0){
            throw new InvalidArgumentException('Obtained marks must be a non-negative number.');
        }
        $statement=$pdo->prepare('SELECT a.max_marks FROM assessments a JOIN enrollments e ON e.course_id=a.course_id WHERE a.assessment_id=:assessment AND e.enrollment_id=:enrollment');
        $statement->execute(['assessment'=>$assessmentId,'enrollment'=>$enrollmentId]);
        $assessment=$statement->fetch();
        if(!$assessment){
            throw new InvalidArgumentException('The selected assessment does not belong to the enrolled course.');
        }
        if((float)$value>(float)$assessment['max_marks']){
            throw new InvalidArgumentException('Obtained marks cannot exceed the maximum of '.$assessment['max_marks'].'.');
        }
        $statement=$pdo->prepare('INSERT INTO marks (enrollment_id,assessment_id,obtained_marks) VALUES (:enrollment,:assessment,:marks) ON DUPLICATE KEY UPDATE obtained_marks=VALUES(obtained_marks)');
        $statement->execute(['enrollment'=>$enrollmentId,'assessment'=>$assessmentId,'marks'=>$value]);
        flash('Marks saved successfully.');
        redirect('marks.php');
    }catch(InvalidArgumentException $exception){
        $error=$exception->getMessage();
    }catch(PDOException $exception){
        error_log($exception->getMessage());
        $error='Marks could not be saved. Confirm that the enrollment and assessment still exist.';
    }
}
$enrollments=$pdo->query('SELECT e.enrollment_id,s.student_id,s.name,c.course_id,c.course_code,c.course_name FROM enrollments e JOIN students s ON s.student_id=e.student_id JOIN courses c ON c.course_id=e.course_id ORDER BY s.name,c.course_code')->fetchAll();
$assessments=$pdo->query('SELECT assessment_id,course_id,assessment_name,assessment_type,max_marks FROM assessments ORDER BY course_id,assessment_id')->fetchAll();
$marks=$pdo->query('SELECT m.mark_id,m.obtained_marks,m.updated_at,s.student_id,s.name AS student_name,c.course_code,a.assessment_name,a.assessment_type,a.max_marks FROM marks m JOIN enrollments e ON e.enrollment_id=m.enrollment_id JOIN students s ON s.student_id=e.student_id JOIN assessments a ON a.assessment_id=m.assessment_id JOIN courses c ON c.course_id=e.course_id ORDER BY m.updated_at DESC')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><p class="eyebrow">ACADEMIC SCORES</p><h2>Enter and update marks</h2></div><span class="count-pill"><?= count($marks) ?> entries</span></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<section class="panel form-panel wide-form"><div class="panel-heading"><div><h3>Record marks</h3><p>Saving an existing student-assessment pair updates its score.</p></div></div>
<?php if($enrollments && $assessments): ?><form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Student and course<select name="enrollment_id" required data-enrollment-select><option value="">Select enrollment</option><?php foreach($enrollments as $enrollment): ?><option value="<?= e($enrollment['enrollment_id']) ?>" data-course="<?= e($enrollment['course_id']) ?>"><?= e($enrollment['student_id'].' — '.$enrollment['name'].' · '.$enrollment['course_code']) ?></option><?php endforeach; ?></select></label>
<label>Assessment<select name="assessment_id" required data-assessment-select><option value="">Select assessment</option><?php foreach($assessments as $assessment): ?><option value="<?= e($assessment['assessment_id']) ?>" data-course="<?= e($assessment['course_id']) ?>"><?= e($assessment['assessment_name'].' · '.$assessment['assessment_type'].' · max '.$assessment['max_marks']) ?></option><?php endforeach; ?></select></label>
<label>Obtained marks<input type="number" name="obtained_marks" min="0" step="0.01" required></label><button class="button primary">Save marks</button></form>
<p class="form-help">The server verifies the assessment's course and maximum before saving.</p>
<?php else: ?><div class="empty-state">Create a course, enrollment, and assessment before entering marks.</div><?php endif; ?></section>
<section class="panel"><div class="panel-heading"><div><h3>Recent mark entries</h3><p>Update an entry by submitting the same student and assessment again.</p></div></div><div class="table-wrap"><table><thead><tr><th>Student</th><th>Assessment</th><th>Type</th><th>Score</th><th>Updated</th></tr></thead><tbody>
<?php foreach($marks as $mark): ?><tr><td><strong><?= e($mark['student_name']) ?></strong><small><?= e($mark['student_id']) ?> · <?= e($mark['course_code']) ?></small></td><td><?= e($mark['assessment_name']) ?></td><td><?= e($mark['assessment_type']) ?></td><td><strong><?= e($mark['obtained_marks']) ?></strong> / <?= e($mark['max_marks']) ?></td><td><?= e(date('M j, Y',strtotime($mark['updated_at']))) ?></td></tr><?php endforeach; ?>
<?php if(!$marks): ?><tr><td colspan="5" class="empty-state">No marks entered yet.</td></tr><?php endif; ?></tbody></table></div></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
