<?php /** @var bool $setup @var ?string $error @var ?string $username */ ?>
<div class="narrow">
    <h1><?= $setup ? 'Создание администратора' : 'Вход' ?></h1>
    <?php if ($setup): ?>
        <p class="muted">В блоге ещё нет пользователей. Придумайте логин и пароль — этот аккаунт станет администратором.</p>
    <?php endif ?>
    <?php if (!empty($error)): ?>
        <div class="flash flash-error"><?= e($error) ?></div>
    <?php endif ?>
    <form method="post" action="/admin/login" class="form">
        <?= App\Csrf::field() ?>
        <label>Логин
            <input name="username" value="<?= e($username ?? '') ?>" required autofocus autocomplete="username">
        </label>
        <label>Пароль
            <input type="password" name="password" required minlength="<?= $setup ? 8 : 1 ?>"
                   autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>">
        </label>
        <button class="btn"><?= $setup ? 'Создать и войти' : 'Войти' ?></button>
    </form>
</div>
