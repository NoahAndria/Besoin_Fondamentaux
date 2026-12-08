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
        return $this->pdo->query(self::SELECT_TASKS . ' WHERE t.deleted_at IS NULL GROUP BY t.id ORDER BY t.id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare(self::SELECT_TASKS . ' WHERE t.id = ? AND t.deleted_at IS NULL GROUP BY t.id');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findDetails(string $taskId, int $page): array
    {
        $statement = $this->pdo->prepare('SELECT d.id, d.description, d.completion_date
            FROM task_details d JOIN tasks t ON t.id = d.task_id
            WHERE d.task_id = ? AND t.deleted_at IS NULL ORDER BY d.id LIMIT 10 OFFSET ?');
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

    public function addDetail(string $taskId, string $description): bool
    {
        $statement = $this->pdo->prepare('INSERT INTO task_details (task_id, description)
            SELECT id, ? FROM tasks WHERE id = ? AND deleted_at IS NULL');
        $statement->execute([$description, $taskId]);
        return $statement->rowCount() === 1;
    }

    public function setCompletion(string $taskId, string $detailId, bool $completed): bool
    {
        $statement = $this->pdo->prepare('UPDATE task_details
            SET completion_date = CASE WHEN ? THEN COALESCE(completion_date, CURRENT_TIMESTAMP) ELSE NULL END
            WHERE task_id = ? AND id = ?
                AND EXISTS (SELECT 1 FROM tasks WHERE id = task_details.task_id AND deleted_at IS NULL)');
        $statement->execute([$completed ? 1 : 0, $taskId, $detailId]);
        return $statement->rowCount() > 0;
    }

    public function update(string $taskId, string $title, array $details): void
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare('UPDATE tasks SET title = ? WHERE id = ? AND deleted_at IS NULL');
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

    public function delete(string $taskId): bool
    {
        return (new ArchiveRepository($this->pdo))->delete('taches', $taskId);
    }
}
