<?php
/** @var string $content @var ?string $title @var string $siteName @var App\Auth $auth */
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $title ? e($title) . ' — ' : '' ?><?= e($siteName) ?></title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header class="site-header">
    <div class="wrap">
        <a class="logo" href="/"><?= e($siteName) ?></a>
        <nav>
            <?php if ($auth->check()): ?>
                <a href="/admin">Админка</a>
                <form method="post" action="/admin/logout" class="inline">
                    <?= App\Csrf::field() ?>
                    <button class="link">Выйти (<?= e($auth->username()) ?>)</button>
                </form>
            <?php else: ?>
                <a href="/admin/login">Войти</a>
            <?php endif ?>
        </nav>
    </div>
</header>
<main class="wrap">
    <?php foreach (flash() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach ?>
    <?= $content ?>
</main>
<footer class="wrap site-footer">Сделано на чистом PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?> + SQLite</footer>
</body>
</html>
