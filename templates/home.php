<?php
/** @var list<array> $posts @var int $page @var int $pages */
use App\Markdown;
?>
<?php if (!$posts): ?>
    <p class="muted">Постов пока нет.</p>
<?php endif ?>

<?php foreach ($posts as $post): ?>
    <article class="card">
        <h2><a href="/post/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a></h2>
        <time class="muted"><?= e(date('d.m.Y', strtotime($post['created_at']))) ?></time>
        <p><?= e(Markdown::excerpt($post['body'])) ?></p>
        <a href="/post/<?= e($post['slug']) ?>">Читать →</a>
    </article>
<?php endforeach ?>

<?php if ($pages > 1): ?>
    <nav class="pager">
        <?php if ($page > 1): ?><a href="/?page=<?= $page - 1 ?>">← Новее</a><?php endif ?>
        <span class="muted">Страница <?= $page ?> из <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="/?page=<?= $page + 1 ?>">Старше →</a><?php endif ?>
    </nav>
<?php endif ?>
