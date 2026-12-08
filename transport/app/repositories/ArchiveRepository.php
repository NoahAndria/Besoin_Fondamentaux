<?php

namespace app\repositories;

use PDO;

class ArchiveRepository
{
    private const TABLES = ['taches' => 'tasks', 'circuits' => 'circuit', 'vehicules' => 'vehicule'];

    public function __construct(private PDO $pdo)
    {
    }

    public function findAll(): array
    {
        return $this->pdo->query("
            SELECT id, 'taches' AS type, title AS label, deleted_at FROM tasks WHERE deleted_at IS NOT NULL
            UNION ALL
            SELECT id, 'circuits', label, deleted_at FROM circuit WHERE deleted_at IS NOT NULL
            UNION ALL
            SELECT id, 'vehicules', immatriculation, deleted_at FROM vehicule WHERE deleted_at IS NOT NULL
            ORDER BY deleted_at DESC, type, id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function restore(string $type, string $id): bool
    {
        return $this->setDeletedAt($type, $id, false);
    }

    public function delete(string $type, string $id): bool
    {
        return $this->setDeletedAt($type, $id, true);
    }

    private function setDeletedAt(string $type, string $id, bool $deleting): bool
    {
        $table = self::TABLES[$type] ?? null;
        if ($table === null) {
            return false;
        }
        $value = $deleting ? 'CURRENT_TIMESTAMP' : 'NULL';
        $condition = $deleting ? 'IS NULL' : 'IS NOT NULL';
        $statement = $this->pdo->prepare("UPDATE $table SET deleted_at = $value WHERE id = ? AND deleted_at $condition");
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }
}
