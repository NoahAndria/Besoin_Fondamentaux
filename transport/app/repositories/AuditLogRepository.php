<?php

namespace app\repositories;

use PDO;

class AuditLogRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function record(string $actionCode, ?int $actorId, string $targetType, ?int $targetId): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO AuditLog (action_code, acteur_id, cible_type, cible_id) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$actionCode, $actorId, $targetType, $targetId]);
    }

    public function actionCodes(): array
    {
        return $this->pdo->query(
            'SELECT DISTINCT action_code FROM AuditLog ORDER BY action_code'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findAll(array $filters = []): array
    {
        $sql = 'SELECT id, action_code, acteur_id, cible_type, cible_id, date_action FROM AuditLog WHERE 1 = 1';
        $params = [];
        foreach (['action_code' => 'action_code = ?', 'date_debut' => 'date(date_action) >= ?', 'date_fin' => 'date(date_action) <= ?'] as $field => $condition) {
            if (($filters[$field] ?? '') !== '') {
                $sql .= ' AND ' . $condition;
                $params[] = $filters[$field];
            }
        }
        $statement = $this->pdo->prepare($sql . ' ORDER BY id DESC');
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
