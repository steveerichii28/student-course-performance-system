<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Assessments';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = post_value('action');
        $id = post_value('assessment_id') === '' && post_value('action') === 'create'
            ? 0
            : require_positive_id(post_value('assessment_id'));
        if ($action === 'delete') {
            $statement=$pdo->prepare('DELETE FROM assessments WHERE assessment_id=:id');
            $statement->execute(['id'=>$id]);
            flash('Assessment deleted with its recorded marks.');
            redirect('assessments.php');
        }
        $courseId=require_positive_id(post_value('course_id'));
        $name=post_value('assessment_name');
        $type=post_value('assessment_type');
        $max=filter_var(post_value('max_marks'),FILTER_VALIDATE_FLOAT);
        if($name==='' || !in_array($type,['Assignment','Internal Exam','Final Exam'],true) || $max===false || $max<=0 || $max>100000){
            throw new InvalidArgumentException('Provide a name, valid assessment type, and positive maximum marks.');
        }
        if($action==='update'){
            $statement=$pdo->prepare('SELECT course_id FROM assessments WHERE assessment_id=:id');
            $statement->execute(['id'=>$id]);
            $existing=$statement->fetch();
            if(!$existing){
                throw new InvalidArgumentException('The assessment no longer exists. Refresh the page and try again.');
            }
            $statement=$pdo->prepare('SELECT MAX(obtained_marks) AS highest_mark FROM marks WHERE assessment_id=:id');
            $statement->execute(['id'=>$id]);
            $highestMark=$statement->fetchColumn();
            if($highestMark!==false && $highestMark!==null && (float)$highestMark>$max){
                throw new InvalidArgumentException('The maximum cannot be lower than an already recorded mark.');
            }
            if((int)$existing['course_id']!==$courseId && $highestMark!==false && $highestMark!==null){
                throw new InvalidArgumentException('An assessment with recorded marks cannot be moved to another course.');
            }
            $statement=$pdo->prepare('UPDATE assessments SET course_id=:course,assessment_name=:name,assessment_type=:type,max_marks=:maximum WHERE assessment_id=:id');
            $parameters=['course'=>$courseId,'name'=>$name,'type'=>$type,'maximum'=>$max,'id'=>$id];
        }else{
            $statement=$pdo->prepare('INSERT INTO assessments (course_id,assessment_name,assessment_type,max_marks) VALUES (:course,:name,:type,:maximum)');
            $parameters=['course'=>$courseId,'name'=>$name,'type'=>$type,'maximum'=>$max];
        }
        $statement->execute($parameters);
        flash($action==='update'?'Assessment updated.':'Assessment created.');
        redirect('assessments.php');
    }catch(InvalidArgumentException $exception){
        $error=$exception->getMessage();
    }catch(PDOException $exception){
        error_log($exception->getMessage());
        $error='Could not save this assessment. Check that the selected course and assessment name are valid.';
    }
}
$courses=$pdo->query('SELECT course_id,course_code,course_name FROM courses ORDER BY course_code')->fetchAll();
$editing=null;
if(isset($_GET['edit']) && is_scalar($_GET['edit'])){$statement=$pdo->prepare('SELECT * FROM assessments WHERE assessment_id=:id');$statement->execute(['id'=>(int)$_GET['edit']]);$editing=$statement->fetch()?:null;}
$assessments=$pdo->query('SELECT a.*,c.course_code,c.course_name,COUNT(m.mark_id) AS marks_entered FROM assessments a JOIN courses c ON c.course_id=a.course_id LEFT JOIN marks m ON m.assessment_id=a.assessment_id GROUP BY a.assessment_id ORDER BY c.course_code,a.assessment_id')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><p class="eyebrow">EVALUATION SETUP</p><h2>Manage assessments</h2></div><span class="count-pill"><?= count($assessments) ?> assessments</span></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="content-grid"><section class="panel form-panel"><div class="panel-heading"><div><h3><?= $editing?'Edit assessment':'Create assessment' ?></h3><p>Assessment totals define the final percentage.</p></div></div>
<?php if($courses): ?><form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $editing?'update':'create' ?>"><input type="hidden" name="assessment_id" value="<?= e($editing['assessment_id']??'') ?>">
<label>Course<select name="course_id" required><option value="">Select a course</option><?php foreach($courses as $course): ?><option value="<?= e($course['course_id']) ?>" <?= (string)($editing['course_id']??'')===(string)$course['course_id']?'selected':'' ?>><?= e($course['course_code'].' — '.$course['course_name']) ?></option><?php endforeach; ?></select></label>
<label>Assessment name<input name="assessment_name" maxlength="120" required value="<?= e($editing['assessment_name']??'') ?>" placeholder="e.g. Assignment 1"></label>
<label>Type<select name="assessment_type" required><?php foreach(['Assignment','Internal Exam','Final Exam'] as $type): ?><option <?= ($editing['assessment_type']??'')===$type?'selected':'' ?>><?= e($type) ?></option><?php endforeach; ?></select></label>
<label>Maximum marks<input type="number" name="max_marks" min="0.01" max="100000" step="0.01" required value="<?= e($editing['max_marks']??'') ?>"></label>
<button class="button primary"><?= $editing?'Save assessment':'Create assessment' ?></button><?php if($editing): ?><a href="assessments.php" class="button secondary">Cancel edit</a><?php endif; ?></form><?php else: ?><div class="empty-state">Create a course before setting assessments.</div><?php endif; ?></section>
<section class="panel"><div class="panel-heading"><div><h3>Assessment register</h3><p>Configured marks and entry progress.</p></div></div><div class="table-wrap"><table><thead><tr><th>Assessment</th><th>Course</th><th>Type</th><th>Maximum</th><th>Actions</th></tr></thead><tbody>
<?php foreach($assessments as $assessment): ?><tr><td><strong><?= e($assessment['assessment_name']) ?></strong><small><?= e($assessment['marks_entered']) ?> mark entries</small></td><td><?= e($assessment['course_code']) ?></td><td><?= e($assessment['assessment_type']) ?></td><td><?= e($assessment['max_marks']) ?></td><td class="actions"><a href="?edit=<?= e($assessment['assessment_id']) ?>">Edit</a><form method="post" data-confirm="Delete this assessment and all of its marks?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="assessment_id" value="<?= e($assessment['assessment_id']) ?>"><button class="text-danger">Delete</button></form></td></tr><?php endforeach; ?>
<?php if(!$assessments): ?><tr><td colspan="5" class="empty-state">No assessments created yet.</td></tr><?php endif; ?></tbody></table></div></section></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
