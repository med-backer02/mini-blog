<?php

declare(strict_types=1);

use App\Auth;
use App\Csrf;
use App\Database;
use App\HttpException;
use App\PostRepository;
use App\Router;
use App\View;

// Встроенный сервер PHP: статические файлы (style.css) отдаём как есть.
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$config = require __DIR__ . '/../src/bootstrap.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

$pdo = Database::connect($config['dsn']);
$posts = new PostRepository($pdo);
$auth = new Auth($pdo);
$view = new View(__DIR__ . '/../templates', ['auth' => $auth, 'siteName' => $config['site_name']]);
$router = new Router();

/** Проверка формы поста. Возвращает [данные, ошибки]. */
$validatePost = static function (array $input): array {
    $data = [
        'title' => trim((string) ($input['title'] ?? '')),
        'body' => trim((string) ($input['body'] ?? '')),
        'published' => ($input['published'] ?? '') === '1',
    ];
    $errors = [];
    if ($data['title'] === '') {
        $errors['title'] = 'Укажите заголовок';
    } elseif (mb_strlen($data['title']) > 200) {
        $errors['title'] = 'Заголовок длиннее 200 символов';
    }
    if ($data['body'] === '') {
        $errors['body'] = 'Пост не может быть пустым';
    }
    return [$data, $errors];
};

$findOr404 = static function (string $id) use ($posts): array {
    $post = ctype_digit($id) ? $posts->find((int) $id) : null;
    return $post ?? throw new HttpException(404, 'Пост не найден');
};

// --- публичная часть ----------------------------------------------------------

$router->get('/', function () use ($posts, $view, $config) {
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $result = $posts->paginatePublished($page, $config['per_page']);
    $pages = max(1, (int) ceil($result['total'] / $config['per_page']));
    if ($page > $pages) {
        throw new HttpException(404, 'Такой страницы нет');
    }
    return $view->render('home', ['posts' => $result['items'], 'page' => $page, 'pages' => $pages]);
});

$router->get('/post/{slug}', function (string $slug) use ($posts, $view) {
    $post = $posts->findPublishedBySlug($slug) ?? throw new HttpException(404, 'Пост не найден');
    return $view->render('post', ['post' => $post, 'title' => $post['title']]);
});

// --- вход ---------------------------------------------------------------------

$router->get('/admin/login', function () use ($auth, $view) {
    if ($auth->check()) {
        redirect('/admin');
    }
    return $view->render('admin/login', ['setup' => !$auth->hasUsers(), 'title' => 'Вход']);
});

$router->post('/admin/login', function () use ($auth, $view) {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $setup = !$auth->hasUsers();

    try {
        if ($setup) {
            $auth->register($username, $password);
        }
        if ($auth->attempt($username, $password)) {
            flash('ok', $setup ? 'Аккаунт создан. Добро пожаловать!' : 'Вы вошли');
            redirect('/admin');
        }
        $error = 'Неверный логин или пароль';
    } catch (InvalidArgumentException $e) {
        $error = $e->getMessage();
    }

    http_response_code(422);
    return $view->render('admin/login', compact('setup', 'error', 'username') + ['title' => 'Вход']);
});

$router->post('/admin/logout', function () use ($auth) {
    $auth->logout();
    redirect('/');
});

// --- админка ------------------------------------------------------------------

$router->get('/admin', function () use ($auth, $posts, $view) {
    $auth->requireLogin();
    return $view->render('admin/index', ['posts' => $posts->all(), 'title' => 'Админка']);
});

$router->get('/admin/posts/new', function () use ($auth, $view) {
    $auth->requireLogin();
    return $view->render('admin/form', [
        'post' => ['title' => '', 'body' => '', 'published' => true],
        'action' => '/admin/posts',
        'title' => 'Новый пост',
    ]);
});

$router->post('/admin/posts', function () use ($auth, $posts, $view, $validatePost) {
    $auth->requireLogin();
    [$data, $errors] = $validatePost($_POST);
    if ($errors) {
        http_response_code(422);
        return $view->render('admin/form', [
            'post' => $data, 'errors' => $errors, 'action' => '/admin/posts', 'title' => 'Новый пост',
        ]);
    }
    $posts->create($data['title'], $data['body'], $data['published']);
    flash('ok', 'Пост создан');
    redirect('/admin');
});

$router->get('/admin/posts/{id}/edit', function (string $id) use ($auth, $view, $findOr404) {
    $auth->requireLogin();
    $post = $findOr404($id);
    return $view->render('admin/form', [
        'post' => $post, 'action' => "/admin/posts/{$post['id']}", 'title' => 'Редактирование',
    ]);
});

$router->post('/admin/posts/{id}', function (string $id) use ($auth, $posts, $view, $validatePost, $findOr404) {
    $auth->requireLogin();
    $post = $findOr404($id);
    [$data, $errors] = $validatePost($_POST);
    if ($errors) {
        http_response_code(422);
        return $view->render('admin/form', [
            'post' => $data + $post, 'errors' => $errors,
            'action' => "/admin/posts/{$post['id']}", 'title' => 'Редактирование',
        ]);
    }
    $posts->update((int) $post['id'], $data['title'], $data['body'], $data['published']);
    flash('ok', 'Изменения сохранены');
    redirect('/admin');
});

$router->post('/admin/posts/{id}/delete', function (string $id) use ($auth, $posts, $findOr404) {
    $auth->requireLogin();
    $post = $findOr404($id);
    $posts->delete((int) $post['id']);
    flash('ok', "Пост «{$post['title']}» удалён");
    redirect('/admin');
});

// --- запуск -------------------------------------------------------------------

try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Csrf::verify($_POST['_csrf'] ?? null);
    }
    echo $router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (HttpException $e) {
    http_response_code($e->status);
    echo $view->render('error', ['status' => $e->status, 'message' => $e->getMessage(), 'title' => (string) $e->status]);
}
