<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
$pageTitle = 'Dashboard';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_value('action') === 'change_password') {
    verify_csrf();
    $current = isset($_POST['current_password']) && is_string($_POST['current_password']) ? $_POST['current_password'] : '';
    $newPassword = isset($_POST['new_password']) && is_string($_POST['new_password']) ? $_POST['new_password'] : '';
    if (strlen($newPassword) < 10) {
        $error = 'Choose a new password with at least 10 characters.';
    } else {
        $statement = $pdo->prepare('SELECT password_hash FROM users WHERE user_id=:id');
        $statement->execute(['id'=>$_SESSION['user_id']]);
        $hash = $statement->fetchColumn();
        if (!$hash || !password_verify($current, (string)$hash)) {
            $error = 'Current password is incorrect.';
        } else {
            $statement = $pdo->prepare('UPDATE users SET password_hash=:hash WHERE user_id=:id');
            $statement->execute(['hash'=>password_hash($newPassword, PASSWORD_DEFAULT),'id'=>$_SESSION['user_id']]);
            flash('Password changed successfully.');
            redirect('dashboard.php');
        }
    }
}
$studentsTotal=(int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$coursesTotal=(int)$pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
$assessmentsTotal=(int)$pdo->query('SELECT COUNT(*) FROM assessments')->fetchColumn();
$enrollments=$pdo->query('SELECT e.enrollment_id,s.student_id,s.name AS student_name,c.course_code,c.course_name FROM enrollments e JOIN students s ON s.student_id=e.student_id JOIN courses c ON c.course_id=e.course_id ORDER BY e.enrolled_at DESC')->fetchAll();
$results=[];
foreach($enrollments as $enrollment){
    $results[$enrollment['enrollment_id']]=enrollment_result($pdo,(int)$enrollment['enrollment_id']);
}
$completePercentages=array_values(array_filter(array_map(static fn($result)=>$result['percentage'],$results),static fn($value)=>$value!==null));
$average=$completePercentages?array_sum($completePercentages)/count($completePercentages):null;
$gradeCounts=[];
foreach($results as $result){
    if($result['complete']){$gradeCounts[$result['grade']]=($gradeCounts[$result['grade']]??0)+1;}
}
$recent=$pdo->query('SELECT student_id,name,department,semester,created_at FROM students ORDER BY created_at DESC LIMIT 5')->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-row"><div><p class="eyebrow">YOUR ACADEMIC OVERVIEW</p><h2>Good day, <?= e($_SESSION['username']) ?></h2><p class="muted">A clear view of your courses, records, and student outcomes.</p></div><a class="button primary" href="reports.php">View reports <span aria-hidden="true">→</span></a></div>
<?php if($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
<div class="stats-grid">
    <article class="stat-card"><div class="stat-icon blue">◉</div><span class="stat-label">Registered students</span><strong><?= $studentsTotal ?></strong><small>Active student records</small></article>
    <article class="stat-card"><div class="stat-icon aqua">▤</div><span class="stat-label">Available courses</span><strong><?= $coursesTotal ?></strong><small>In the course catalog</small></article>
    <article class="stat-card"><div class="stat-icon violet">▣</div><span class="stat-label">Assessments</span><strong><?= $assessmentsTotal ?></strong><small>Across all courses</small></article>
    <article class="stat-card"><div class="stat-icon green">%</div><span class="stat-label">Overall average</span><strong><?= $average===null?'—':number_format($average,1).'%' ?></strong><small><?= count($completePercentages) ?> completed course results</small></article>
</div>
<div class="dashboard-grid">
    <section class="panel"><div class="panel-heading"><div><h3>Grade distribution</h3><p>Completed student-course results only.</p></div><span class="legend-dot"></span></div>
        <?php $order=['O','A+','A','B+','B','C','F']; $maxCount=max(1,$gradeCounts?max($gradeCounts):0); ?>
        <div class="chart-bars"><?php foreach($order as $grade): $count=$gradeCounts[$grade]??0; ?><div class="chart-column"><span class="bar-value"><?= $count ?></span><div class="bar-track"><div class="bar-fill <?= $count===0?'empty-bar':'' ?>" style="height:<?= (int)round($count/$maxCount*100) ?>%"></div></div><span class="bar-label"><?= e($grade) ?></span></div><?php endforeach; ?></div>
        <?php if(!$gradeCounts): ?><p class="muted chart-empty">Grade results will appear when every assessment has marks.</p><?php endif; ?>
    </section>
    <section class="panel"><div class="panel-heading"><div><h3>Recent students</h3><p>Latest records added to the system.</p></div><a class="subtle-link" href="students.php">View all →</a></div>
        <div class="recent-list"><?php foreach($recent as $student): ?><a class="recent-item" href="reports.php?student=<?= rawurlencode($student['student_id']) ?>"><span class="avatar soft"><?= e(strtoupper(substr($student['name'],0,1))) ?></span><span class="recent-main"><strong><?= e($student['name']) ?></strong><small><?= e($student['student_id']) ?> · <?= e($student['department']) ?></small></span><span class="recent-sem">Sem <?= e($student['semester']) ?></span></a><?php endforeach; ?>
        <?php if(!$recent): ?><div class="empty-state">No student records available yet.</div><?php endif; ?></div>
    </section>
</div>
<section class="panel results-overview"><div class="panel-heading"><div><h3>Course result snapshot</h3><p>Incomplete assessment records stay pending and are excluded from averages.</p></div><a class="subtle-link" href="results.php">All results →</a></div>
<div class="table-wrap"><table><thead><tr><th>Student</th><th>Course</th><th>Progress</th><th>Percentage</th><th>Grade</th><th>Status</th></tr></thead><tbody>
<?php foreach(array_slice($enrollments,0,6) as $enrollment): $result=$results[$enrollment['enrollment_id']]; ?><tr><td><strong><?= e($enrollment['student_name']) ?></strong><small><?= e($enrollment['student_id']) ?></small></td><td><?= e($enrollment['course_code']) ?></td><td><?= $result['complete']?'Complete':'Marks pending' ?></td><td><?= $result['percentage']===null?'—':number_format($result['percentage'],2).'%' ?></td><td><span class="grade-chip"><?= e($result['grade']) ?></span></td><td><span class="status <?= $result['status']==='PASS'?'passed':($result['status']==='FAIL'?'failed':'pending') ?>"><?= e($result['status']) ?></span></td></tr><?php endforeach; ?>
<?php if(!$enrollments): ?><tr><td colspan="6" class="empty-state">Enroll students to see course results.</td></tr><?php endif; ?></tbody></table></div></section>
<section class="panel password-panel"><div class="panel-heading"><div><h3>Update admin password</h3><p>Use a unique password with at least 10 characters.</p></div></div><form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="change_password"><label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label><label>New password<input type="password" name="new_password" minlength="10" required autocomplete="new-password"></label><button class="button secondary">Change password</button></form></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
