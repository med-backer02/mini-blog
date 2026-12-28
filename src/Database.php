<?php

declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    public static function connect(string $dsn): PDO
    {
        $pdo = new PDO($dsn, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        self::migrate($pdo);
        return $pdo;
    }

    public static function migrate(PDO $pdo): void
    {
        $fresh = $pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'posts'")
            ->fetchColumn() === false;

        $pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS users (
                id            INTEGER PRIMARY KEY AUTOINCREMENT,
                username      TEXT    NOT NULL UNIQUE,
                password_hash TEXT    NOT NULL,
                created_at    TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS posts (
                id         INTEGER PRIMARY KEY AUTOINCREMENT,
                title      TEXT    NOT NULL,
                slug       TEXT    NOT NULL UNIQUE,
                body       TEXT    NOT NULL,
                published  INTEGER NOT NULL DEFAULT 0,
                created_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
            );
            CREATE INDEX IF NOT EXISTS idx_posts_published ON posts (published, created_at);
        SQL);

        if ($fresh) {
            (new PostRepository($pdo))->create(
                'Привет, мир!',
                "Это первый пост вашего блога.\n\n"
                . "Тексты пишутся в **Markdown**: *курсив*, `код`, [ссылки](https://www.php.net), списки:\n\n"
                . "- зайдите в `/admin`\n- создайте аккаунт администратора\n- напишите свой пост\n\n"
                . "> Этот пост можно отредактировать или удалить в админке.",
                true,
            );
        }
    }
}
