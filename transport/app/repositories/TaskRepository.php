<?php

namespace app\repositories;

use PDO;

class TaskRepository
{
    private const SELECT_TASKS = 'SELECT t.id, t.title, COUNT(d.id) AS detail_count,
        (COUNT(d.id) > 0 AND COUNT(d.completion_date) = COUNT(d.id)) AS done
        FROM tasks t LEFT JOIN task_details d ON d.task_id = t.id';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAll(): array
    {
        return $this->pdo->query(self::SELECT_TASKS . ' GROUP BY t.id ORDER BY t.id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare(self::SELECT_TASKS . ' WHERE t.id = ? GROUP BY t.id');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findDetails(string $taskId, int $page): array
    {
        $statement = $this->pdo->prepare('SELECT id, description, completion_date FROM task_details WHERE task_id = ? ORDER BY id LIMIT 10 OFFSET ?');
        $statement->bindValue(1, $taskId);
        $statement->bindValue(2, ($page - 1) * 10, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(string $title): string
    {
        $this->pdo->prepare('INSERT INTO tasks (title) VALUES (?)')->execute([$title]);
        return $this->pdo->lastInsertId();
    }

    public function addDetail(string $taskId, string $description): void
    {
        $this->pdo->prepare('INSERT INTO task_details (task_id, description) VALUES (?, ?)')->execute([$taskId, $description]);
    }

    public function setCompletion(string $taskId, string $detailId, bool $completed): bool
    {
        $statement = $this->pdo->prepare('UPDATE task_details
            SET completion_date = CASE WHEN ? THEN COALESCE(completion_date, CURRENT_TIMESTAMP) ELSE NULL END
            WHERE task_id = ? AND id = ?');
        $statement->execute([$completed ? 1 : 0, $taskId, $detailId]);
        return $statement->rowCount() > 0;
    }

    public function update(string $taskId, string $title, array $details): void
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare('UPDATE tasks SET title = ? WHERE id = ?');
            $statement->execute([$title, $taskId]);
            if ($statement->rowCount() === 0) {
                throw new \DomainException('Task changed. Reload the page before saving.');
            }
            $statement = $this->pdo->prepare('UPDATE task_details SET description = ? WHERE id = ? AND task_id = ?');
            foreach ($details as $id => $description) {
                $statement->execute([$description, $id, $taskId]);
                if ($statement->rowCount() === 0) {
                    throw new \DomainException('Subtask changed. Reload the page before saving.');
                }
            }
            $this->pdo->commit();
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }

    public function delete(string $taskId): void
    {
        $this->pdo->beginTransaction();
        try {
            // Older databases do not have ON DELETE CASCADE.
            $this->pdo->prepare('DELETE FROM task_details WHERE task_id = ?')->execute([$taskId]);
            $this->pdo->prepare('DELETE FROM tasks WHERE id = ?')->execute([$taskId]);
            $this->pdo->commit();
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }
}
