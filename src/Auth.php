<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Один или несколько администраторов. Первый аккаунт создаётся через форму,
 * пока в базе нет ни одного пользователя.
 */
final class Auth
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function hasUsers(): bool
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    }

    public function register(string $username, string $password): void
    {
        if (!preg_match('/^[\w.-]{3,32}$/u', $username)) {
            throw new \InvalidArgumentException('Логин: 3–32 символа, буквы, цифры, . _ -');
        }
        if (mb_strlen($password) < 8) {
            throw new \InvalidArgumentException('Пароль должен быть не короче 8 символов');
        }
        $stmt = $this->pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
    }

    public function attempt(string $username, string $password): bool
    {
        $stmt = $this->pdo->prepare('SELECT id, password_hash FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return false;
        }
        session_regenerate_id(true); // защита от фиксации сессии
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $username;
        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public function check(): bool
    {
        return isset($_SESSION['user_id']);
    }

    public function username(): ?string
    {
        return $_SESSION['username'] ?? null;
    }

    public function requireLogin(): void
    {
        if (!$this->check()) {
            redirect('/admin/login');
        }
    }
}
