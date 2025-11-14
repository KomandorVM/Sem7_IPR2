<?php
declare(strict_types=1);

namespace Models;

use Config\Database;
use PDO;

class TagModel {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getConnection();
    }

    public function getAll(): array {
        $stmt = $this->pdo->query('SELECT id, name, slug, created_at, updated_at FROM tags ORDER BY id DESC');
        return $stmt->fetchAll();
    }

    public function getById(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT id, name, slug, created_at, updated_at FROM tags WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int {
        $stmt = $this->pdo->prepare('INSERT INTO tags (name, slug) VALUES (:name, :slug)');
        $stmt->execute([
            ':name' => $data['name'],
            ':slug' => $data['slug']
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): bool {
        $stmt = $this->pdo->prepare('UPDATE tags SET name = :name, slug = :slug, updated_at = NOW() WHERE id = :id');
        return $stmt->execute([
            ':name' => $data['name'],
            ':slug' => $data['slug'],
            ':id' => $id
        ]);
    }

    public function delete(int $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM tags WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function existsBySlug(string $slug): bool {
        $stmt = $this->pdo->prepare('SELECT 1 FROM tags WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        return (bool)$stmt->fetchColumn();
    }
}
