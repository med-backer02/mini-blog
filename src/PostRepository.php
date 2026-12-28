<?php

declare(strict_types=1);

namespace App;

use PDO;

final class PostRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /** @return array{items: list<array>, total: int} */
    public function paginatePublished(int $page, int $perPage): array
    {
        $total = (int) $this->pdo->query('SELECT COUNT(*) FROM posts WHERE published = 1')->fetchColumn();
        $stmt = $this->pdo->prepare(
            'SELECT * FROM posts WHERE published = 1 ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    public function all(): array
    {
        return $this->pdo->query('SELECT * FROM posts ORDER BY created_at DESC, id DESC')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findPublishedBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM posts WHERE slug = ? AND published = 1');
        $stmt->execute([$slug]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $title, string $body, bool $published): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO posts (title, slug, body, published) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$title, $this->uniqueSlug(Slug::from($title)), $body, (int) $published]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $title, string $body, bool $published): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE posts SET title = ?, slug = ?, body = ?, published = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $stmt->execute([$title, $this->uniqueSlug(Slug::from($title), $id), $body, (int) $published, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM posts WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }

    /** privet-mir, privet-mir-2, privet-mir-3 ... */
    private function uniqueSlug(string $base, ?int $exceptId = null): string
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM posts WHERE slug = ? AND id IS NOT ?');
        $slug = $base;
        for ($n = 2; ; $n++) {
            $stmt->execute([$slug, $exceptId]);
            if ($stmt->fetchColumn() === false) {
                return $slug;
            }
            $slug = $base . '-' . $n;
        }
    }
}
