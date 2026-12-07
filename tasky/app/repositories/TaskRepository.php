<?php

namespace app\repositories;

use PDO;

class TaskRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAll(): array
    {
        return $this->pdo->query('SELECT id, title FROM tasks ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, title FROM tasks WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findDetails(string $taskId): array
    {
        $statement = $this->pdo->prepare('SELECT id, description FROM task_details WHERE task_id = ? ORDER BY id');
        $statement->execute([$taskId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
