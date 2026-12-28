<?php

declare(strict_types=1);

/** Экранирование для вывода в HTML. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Редирект после POST (303 See Other) и завершение запроса. */
function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

/** Одноразовое сообщение: flash('ok', '...') записывает, flash() забирает все. */
function flash(?string $type = null, ?string $message = null): array
{
    if ($type !== null) {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
        return [];
    }
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}
