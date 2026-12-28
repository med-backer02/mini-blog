# Мини-блог на чистом PHP

Блог без фреймворков и Composer: свой роутер, шаблоны, Markdown-рендерер и админка.
PHP 8.2+, база SQLite через PDO.

| Лента постов | Страница поста |
|---|---|
| ![Главная](docs/home.jpg) | ![Пост](docs/post.jpg) |
| **Админка** | **Редактор** |
| ![Админка](docs/admin.jpg) | ![Редактор](docs/editor.jpg) |

## Возможности

- лента постов с пагинацией, страница поста по ЧПУ-слагу (`/post/privet-mir`, кириллица транслитерируется);
- посты в Markdown: заголовки, жирный/курсив, код, ссылки, списки, цитаты;
- админка: создание, редактирование и удаление постов, черновики;
- первый вход создаёт аккаунт администратора (пароль хранится через `password_hash`);
- защита: CSRF-токены на всех POST-формах, экранирование вывода, фильтрация `javascript:` ссылок,
  `session_regenerate_id` при входе, `HttpOnly` + `SameSite` cookie;
- тёмная тема через `prefers-color-scheme`.

## Запуск

```powershell
php -S localhost:8000 -t public public/index.php
```

Откройте http://localhost:8000, затем `/admin` — там будет форма создания администратора.
База создаётся сама в `data/blog.sqlite`. Другая база: переменная `BLOG_DSN`, название сайта: `BLOG_NAME`.

## Тесты

```powershell
php tests/run.php
```

## Структура

```
public/
  index.php        — фронт-контроллер и все маршруты
  style.css
src/
  bootstrap.php    — автозагрузка и конфиг
  Router.php       — маршруты с параметрами {slug}, 404/405
  Database.php     — подключение, миграция, стартовый пост
  PostRepository.php
  Auth.php, Csrf.php
  Markdown.php     — безопасный рендерер
  Slug.php, View.php, helpers.php
templates/         — шаблоны на нативном PHP
tests/run.php      — тесты без PHPUnit
```

## Идеи для развития

- RSS-лента `/feed.xml`;
- теги и поиск по постам;
- загрузка картинок;
- перейти на Composer + PHPUnit и PSR-7.
