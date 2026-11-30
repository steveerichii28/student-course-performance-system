<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$navigation = [
    ['dashboard.php', 'Overview', '⌂'],
    ['students.php', 'Students', '◉'],
    ['courses.php', 'Courses', '▤'],
    ['enrollments.php', 'Enrollments', '↗'],
    ['assessments.php', 'Assessments', '▣'],
    ['marks.php', 'Marks entry', '✎'],
    ['results.php', 'Results', '◈'],
    ['reports.php', 'Reports', '▧'],
];
?>
<aside class="sidebar" data-sidebar>
    <a class="brand" href="dashboard.php"><span class="brand-mark small">SC</span><span>Campus<span class="brand-light">Board</span></span></a>
    <p class="nav-caption">WORKSPACE</p>
    <nav>
        <?php foreach ($navigation as [$file, $label, $icon]): ?>
            <a class="nav-link <?= $currentPage === $file ? 'active' : '' ?>" href="<?= e($file) ?>">
                <span class="nav-icon"><?= e($icon) ?></span><span><?= e($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-note"><strong>Academic records</strong><span>One place for every result.</span></div>
</aside>
