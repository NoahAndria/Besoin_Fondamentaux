<?php

namespace app\repositories;

use PDO;

class CircuitRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAll(): array
    {
        return $this->pdo->query('SELECT id, label, duree_estimee_minutes, prix_ar FROM circuit WHERE deleted_at IS NULL ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, label, duree_estimee_minutes, prix_ar FROM circuit WHERE id = ? AND deleted_at IS NULL');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(string $label, int $duration, int $price): void
    {
        $statement = $this->pdo->prepare('INSERT INTO circuit (label, duree_estimee_minutes, prix_ar) VALUES (?, ?, ?)');
        $statement->execute([$label, $duration, $price]);
    }

    public function update(string $id, string $label, int $duration, int $price): bool
    {
        $statement = $this->pdo->prepare('UPDATE circuit SET label = ?, duree_estimee_minutes = ?, prix_ar = ? WHERE id = ? AND deleted_at IS NULL');
        $statement->execute([$label, $duration, $price, $id]);
        return $statement->rowCount() > 0;
    }
}
