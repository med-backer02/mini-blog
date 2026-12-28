<?php /** @var list<array> $posts */ ?>
<div class="toolbar">
    <h1>Посты</h1>
    <a class="btn" href="/admin/posts/new">+ Новый пост</a>
</div>

<?php if (!$posts): ?>
    <p class="muted">Постов нет — самое время написать первый.</p>
<?php else: ?>
    <table class="table">
        <thead><tr><th>Заголовок</th><th>Статус</th><th>Создан</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($posts as $post): ?>
            <tr>
                <td>
                    <?php if ($post['published']): ?>
                        <a href="/post/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a>
                    <?php else: ?>
                        <?= e($post['title']) ?>
                    <?php endif ?>
                </td>
                <td><?= $post['published'] ? '<span class="badge ok">опубликован</span>' : '<span class="badge">черновик</span>' ?></td>
                <td class="muted"><?= e(date('d.m.Y', strtotime($post['created_at']))) ?></td>
                <td class="actions">
                    <a href="/admin/posts/<?= (int) $post['id'] ?>/edit">Изменить</a>
                    <form method="post" action="/admin/posts/<?= (int) $post['id'] ?>/delete" class="inline"
                          onsubmit="return confirm('Удалить пост безвозвратно?')">
                        <?= App\Csrf::field() ?>
                        <button class="link danger">Удалить</button>
                    </form>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
<?php endif ?>
