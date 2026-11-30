<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$flashMessage = take_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Student Course Performance</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" type="button" aria-label="Toggle navigation" data-menu-toggle>☰</button>
            <div><p class="eyebrow">STUDENT COURSE PERFORMANCE</p><h1><?= e($pageTitle) ?></h1></div>
            <div class="topbar-user"><span class="avatar"><?= e(strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1))) ?></span><span><?= e($_SESSION['username'] ?? 'Admin') ?></span><a href="../logout.php">Sign out</a></div>
        </header>
        <section class="page-content">
            <?php if ($flashMessage): ?>
                <div class="alert <?= e($flashMessage['type']) ?>"><?= e($flashMessage['message']) ?></div>
            <?php endif; ?>
