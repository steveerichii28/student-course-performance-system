<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle='Results';
$rows=$pdo->query('SELECT e.enrollment_id,s.student_id,s.name AS student_name,c.course_code,c.course_name FROM enrollments e JOIN students s ON s.student_id=e.student_id JOIN courses c ON c.course_id=e.course_id ORDER BY s.name,c.course_code')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="section-heading"><div><p class="eyebrow">AUTOMATIC CALCULATION</p><h2>Student course results</h2><p class="muted">Results are released only after every assessment for a course has a mark.</p></div><a class="button secondary" href="reports.php">Open marksheets</a></div>
<section class="panel"><div class="panel-heading"><div><h3>Results register</h3><p>Percentage = total obtained ÷ total maximum × 100 · pass mark: <?= e(number_format(passing_percentage(),2)) ?>%.</p></div><span class="count-pill"><?= count($rows) ?> course records</span></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Course</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Result</th><th>Report</th></tr></thead><tbody>
<?php foreach($rows as $row): $result=enrollment_result($pdo,(int)$row['enrollment_id']); ?><tr><td><strong><?= e($row['student_name']) ?></strong><small><?= e($row['student_id']) ?></small></td><td><strong><?= e($row['course_code']) ?></strong><small><?= e($row['course_name']) ?></small></td><td><?= $result['complete']?e(number_format($result['obtained'],2)).' / '.e(number_format($result['maximum'],2)):'—' ?></td><td><?= $result['percentage']===null?'—':number_format($result['percentage'],2).'%' ?></td><td><span class="grade-chip"><?= e($result['grade']) ?></span></td><td><span class="status <?= $result['status']==='PASS'?'passed':($result['status']==='FAIL'?'failed':'pending') ?>"><?= e($result['status']) ?></span></td><td><a href="reports.php?enrollment=<?= e($row['enrollment_id']) ?>">View report →</a></td></tr><?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="7" class="empty-state">No student enrollments are available.</td></tr><?php endif; ?></tbody></table></div></section>
<section class="grade-scale"><?php foreach($pdo->query('SELECT grade,min_percentage,max_percentage FROM grade_scale ORDER BY min_percentage DESC')->fetchAll() as $grade): ?><div><strong><?= e($grade['grade']) ?></strong><span><?= e(number_format((float)$grade['min_percentage'],0)) ?>–<?= e(number_format((float)$grade['max_percentage'],2)) ?>%</span></div><?php endforeach; ?></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
