<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle='Student reports';
$students=$pdo->query('SELECT student_id,name,department,semester FROM students ORDER BY name')->fetchAll();
$selectedStudent=isset($_GET['student']) && is_string($_GET['student']) ? trim($_GET['student']) : '';
$requestedEnrollment=isset($_GET['enrollment']) && is_scalar($_GET['enrollment'])
    ? filter_var((string)$_GET['enrollment'],FILTER_VALIDATE_INT)
    : false;
$selectedEnrollment=$requestedEnrollment===false?0:(int)$requestedEnrollment;
$where='';$params=[];
if($selectedEnrollment>0){$where=' AND e.enrollment_id=:enrollment';$params['enrollment']=$selectedEnrollment;}
elseif($selectedStudent!==''){$where=' AND s.student_id=:student';$params['student']=$selectedStudent;}
$statement=$pdo->prepare('SELECT e.enrollment_id,s.student_id,s.name AS student_name,s.department,s.semester,c.course_code,c.course_name,c.credits FROM enrollments e JOIN students s ON s.student_id=e.student_id JOIN courses c ON c.course_id=e.course_id WHERE 1=1'.$where.' ORDER BY c.course_code');
$statement->execute($params);$reports=$statement->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading no-print"><div><p class="eyebrow">INDIVIDUAL PERFORMANCE</p><h2>Student marksheets</h2><p class="muted">Select a student to view marks course by course.</p></div><?php if($reports): ?><button class="button primary" type="button" data-print>Print marksheet</button><?php endif; ?></div>
<section class="panel filter-panel no-print"><form method="get" class="inline-form"><label>Student<select name="student"><option value="">All students</option><?php foreach($students as $student): ?><option value="<?= e($student['student_id']) ?>" <?= $selectedStudent===$student['student_id']?'selected':'' ?>><?= e($student['student_id'].' — '.$student['name']) ?></option><?php endforeach; ?></select></label><button class="button secondary">Show marksheet</button><?php if($selectedStudent||$selectedEnrollment): ?><a href="reports.php" class="button secondary">Clear</a><?php endif; ?></form></section>
<?php if(!$reports): ?><section class="panel empty-state"><?= $students?'Select a student with course enrollment to generate a marksheet.':'Add students and enrollments before generating reports.' ?></section><?php endif; ?>
<?php foreach($reports as $report):
    $statement=$pdo->prepare("SELECT a.assessment_name,a.assessment_type,a.max_marks,m.obtained_marks FROM assessments a LEFT JOIN marks m ON m.assessment_id=a.assessment_id AND m.enrollment_id=:enrollment WHERE a.course_id=(SELECT course_id FROM enrollments WHERE enrollment_id=:enrollment2) ORDER BY FIELD(a.assessment_type,'Assignment','Internal Exam','Final Exam'),a.assessment_id");
    $statement->execute(['enrollment'=>$report['enrollment_id'],'enrollment2'=>$report['enrollment_id']]);
    $assessmentRows=$statement->fetchAll();
    $result=enrollment_result($pdo,(int)$report['enrollment_id']);
?>
<article class="marksheet panel">
    <div class="marksheet-header"><div class="report-brand"><span class="brand-mark small">SC</span><div><p class="eyebrow">STUDENT COURSE PERFORMANCE SYSTEM</p><h2>Academic marksheet</h2></div></div><div class="report-status"><span class="status <?= $result['status']==='PASS'?'passed':($result['status']==='FAIL'?'failed':'pending') ?>"><?= e($result['status']) ?></span></div></div>
    <div class="student-meta"><div><span>Student name</span><strong><?= e($report['student_name']) ?></strong></div><div><span>Student ID</span><strong><?= e($report['student_id']) ?></strong></div><div><span>Department</span><strong><?= e($report['department']) ?></strong></div><div><span>Semester</span><strong><?= e($report['semester']) ?></strong></div></div>
    <div class="report-course"><div><span>Course</span><strong><?= e($report['course_code']) ?> — <?= e($report['course_name']) ?></strong></div><span><?= e($report['credits']) ?> credits</span></div>
    <div class="table-wrap"><table><thead><tr><th>Assessment</th><th>Type</th><th>Obtained</th><th>Maximum</th><th>Score</th></tr></thead><tbody>
    <?php foreach($assessmentRows as $assessment): ?><tr><td><?= e($assessment['assessment_name']) ?></td><td><?= e($assessment['assessment_type']) ?></td><td><?= $assessment['obtained_marks']===null?'Pending':e(number_format((float)$assessment['obtained_marks'],2)) ?></td><td><?= e(number_format((float)$assessment['max_marks'],2)) ?></td><td><?= $assessment['obtained_marks']===null?'—':number_format((float)$assessment['obtained_marks']/(float)$assessment['max_marks']*100,1).'%' ?></td></tr><?php endforeach; ?>
    <?php if(!$assessmentRows): ?><tr><td colspan="5" class="empty-state">No assessments have been set for this course.</td></tr><?php endif; ?>
    </tbody></table></div>
    <div class="result-summary"><div><span>Total obtained</span><strong><?= $result['complete']?number_format($result['obtained'],2):'PENDING' ?></strong></div><div><span>Total maximum</span><strong><?= $result['complete']?number_format($result['maximum'],2):'—' ?></strong></div><div><span>Percentage</span><strong><?= $result['percentage']===null?'RESULT PENDING':number_format($result['percentage'],2).'%' ?></strong></div><div><span>Grade</span><strong><?= e($result['grade']) ?></strong></div></div>
    <p class="report-footnote">Result is pending until marks are recorded for every assessment in this course. Passing threshold: <?= e(number_format(passing_percentage(),2)) ?>%.</p>
</article>
<?php endforeach; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
