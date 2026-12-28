<?php

/**
 * Минимальный тест-раннер без PHPUnit: php tests/run.php
 */

declare(strict_types=1);

use App\Database;
use App\HttpException;
use App\Markdown;
use App\PostRepository;
use App\Router;
use App\Slug;

require __DIR__ . '/../src/bootstrap.php';

$tests = [];
function test(string $name, callable $fn): void
{
    $GLOBALS['tests'][$name] = $fn;
}
function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new AssertionError(($msg ? "$msg\n" : '') . 'ожидалось: ' . var_export($expected, true) . "\nполучено:  " . var_export($actual, true));
    }
}
function assertContains(string $needle, string $haystack): void
{
    if (!str_contains($haystack, $needle)) {
        throw new AssertionError("строка не содержит «{$needle}»:\n$haystack");
    }
}
function assertNotContains(string $needle, string $haystack): void
{
    if (str_contains($haystack, $needle)) {
        throw new AssertionError("строка не должна содержать «{$needle}»:\n$haystack");
    }
}

// --- Slug -----------------------------------------------------------------------

test('slug транслитерирует кириллицу', function () {
    assertSame('privet-mir', Slug::from('Привет, мир!'));
    assertSame('schuka-i-ezh-2026', Slug::from('Щука и Ёж — 2026'));
    assertSame('post', Slug::from('!!!'));
});

// --- Markdown -------------------------------------------------------------------

test('markdown: базовая разметка', function () {
    $html = Markdown::toHtml("# Заголовок\n\nТекст **жирный** и *курсив*, `a < b`.\n\n- раз\n- два\n\n1. один\n\n> цитата");
    assertContains('<h1>Заголовок</h1>', $html);
    assertContains('<strong>жирный</strong>', $html);
    assertContains('<em>курсив</em>', $html);
    assertContains('<code>a &lt; b</code>', $html);
    assertContains("<ul>\n<li>раз</li>\n<li>два</li>\n</ul>", $html);
    assertContains("<ol>\n<li>один</li>\n</ol>", $html);
    assertContains('<blockquote><p>цитата</p></blockquote>', $html);
});

test('markdown: блок кода не размечается', function () {
    $html = Markdown::toHtml("```\n**не жирный** <b>\n```");
    assertSame("<pre><code>**не жирный** &lt;b&gt;</code></pre>", $html);
});

test('markdown: сырой HTML экранируется (XSS)', function () {
    $html = Markdown::toHtml('<script>alert(1)</script> <img src=x onerror=alert(1)>');
    assertNotContains('<script>', $html);
    assertNotContains('<img', $html);
});

test('markdown: опасные ссылки отбрасываются', function () {
    assertContains('<a href="https://php.net" rel="noopener nofollow">PHP</a>', Markdown::inline('[PHP](https://php.net)'));
    assertContains('<a href="/post/x">тут</a>', Markdown::inline('[тут](/post/x)'));
    assertSame('клик', Markdown::inline('[клик](javascript:alert`1`)'));
    assertSame('клик', Markdown::inline('[клик](//evil.example)'));
    assertNotContains('" onmouseover', Markdown::inline('[x](https://a.b/"onmouseover="alert(1))'));
});

test('markdown: выжимка', function () {
    assertSame('Привет мир', Markdown::excerpt("# Привет\n\n**мир**"));
    assertSame('абв…', Markdown::excerpt('абвгд', 3));
    assertSame('см. документацию', Markdown::excerpt('см. [документацию](https://php.net/docs)'));
    assertSame('Список: раз <script> 2 > 1 цитата snake_case', Markdown::excerpt("Список:\n- раз `<script>`\n1. 2 > 1\n> цитата\n\nsnake_case\n```\nкод\n```"));
});

// --- Router ---------------------------------------------------------------------

test('router: параметры, 404 и 405', function () {
    $r = new Router();
    $r->get('/', fn () => 'home');
    $r->get('/post/{slug}', fn (string $slug) => "post:$slug");
    $r->post('/admin/posts/{id}/delete', fn (string $id) => "del:$id");

    assertSame('home', $r->dispatch('GET', '/?page=2'));
    assertSame('post:privet-mir', $r->dispatch('GET', '/post/privet-mir/'));
    assertSame('del:7', $r->dispatch('POST', '/admin/posts/7/delete'));

    foreach ([['GET', '/nope', 404], ['GET', '/admin/posts/7/delete', 405]] as [$m, $uri, $code]) {
        try {
            $r->dispatch($m, $uri);
            throw new AssertionError("ожидался $code для $uri");
        } catch (HttpException $e) {
            assertSame($code, $e->status);
        }
    }
});

// --- PostRepository -------------------------------------------------------------

test('posts: сид, уникальные слаги, публикация, пагинация', function () {
    $pdo = Database::connect('sqlite::memory:');
    $repo = new PostRepository($pdo);
    assertSame(1, count($repo->all()), 'в новой базе есть приветственный пост');

    $a = $repo->create('Тест', 'a', true);
    $b = $repo->create('Тест', 'b', true);
    $draft = $repo->create('Черновик', 'c', false);

    assertSame('test', $repo->find($a)['slug']);
    assertSame('test-2', $repo->find($b)['slug']);
    assertSame(null, $repo->findPublishedBySlug('chernovik'), 'черновик не виден публично');

    $page = $repo->paginatePublished(1, 2);
    assertSame(3, $page['total']);
    assertSame(2, count($page['items']));

    $repo->update($a, 'Тест', 'a2', true); // слаг не должен смениться на test-3
    assertSame('test', $repo->find($a)['slug']);

    assertSame(true, $repo->delete($draft));
    assertSame(false, $repo->delete($draft));
});

// --- запуск ---------------------------------------------------------------------

$failed = 0;
foreach ($tests as $name => $fn) {
    try {
        $fn();
        echo "  ✔ $name\n";
    } catch (Throwable $e) {
        $failed++;
        echo "  ✘ $name\n    " . str_replace("\n", "\n    ", $e->getMessage()) . "\n";
    }
}
$total = count($tests);
echo "\n" . ($failed ? "Провалено: $failed из $total\n" : "Все тесты прошли: $total\n");
exit($failed ? 1 : 0);
