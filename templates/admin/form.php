<?php
/** @var array $post @var string $action @var string $title */
$errors ??= [];
?>
<h1><?= e($title) ?></h1>
<form method="post" action="<?= e($action) ?>" class="form">
    <?= App\Csrf::field() ?>
    <label>Заголовок
        <input name="title" value="<?= e($post['title']) ?>" maxlength="200" required>
        <?php if (isset($errors['title'])): ?><small class="error"><?= e($errors['title']) ?></small><?php endif ?>
    </label>
    <label>Текст (Markdown)
        <textarea name="body" rows="16" required><?= e($post['body']) ?></textarea>
        <?php if (isset($errors['body'])): ?><small class="error"><?= e($errors['body']) ?></small><?php endif ?>
    </label>
    <label class="checkbox">
        <input type="checkbox" name="published" value="1" <?= $post['published'] ? 'checked' : '' ?>>
        Опубликовать
    </label>
    <div class="form-actions">
        <button class="btn">Сохранить</button>
        <a href="/admin">Отмена</a>
    </div>
    <details class="muted">
        <summary>Шпаргалка по разметке</summary>
        <pre># Заголовок   **жирный**   *курсив*   `код`
[ссылка](https://example.com)
- пункт списка     1. нумерованный
> цитата           ``` блок кода ```</pre>
    </details>
</form>
