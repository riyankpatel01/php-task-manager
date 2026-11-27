<?php
/** @var string $title */
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Task Manager') ?> · TaskFlow</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav class="topbar">
    <a href="index.php" class="brand">✅ TaskFlow</a>
    <?php if (current_user_id() !== null): ?>
        <div class="user">
            <span>Hi, <?= e($_SESSION['user_name'] ?? '') ?></span>
            <form method="post" action="logout.php" class="inline">
                <?= csrf_field() ?>
                <button class="btn btn-ghost">Log out</button>
            </form>
        </div>
    <?php endif; ?>
</nav>
<main class="container">
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endif; ?>
