<?php
/** @var array $post */
use App\Markdown;
?>
<article class="post">
    <h1><?= e($post['title']) ?></h1>
    <time class="muted"><?= e(date('d.m.Y H:i', strtotime($post['created_at']))) ?></time>
    <div class="post-body"><?= Markdown::toHtml($post['body']) ?></div>
</article>
<p><a href="/">← Все посты</a></p>
