<?php

namespace app\repositories;

use PDO;

class UserRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.email, u.password_hash, u.active, r.label AS role
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.email = ?'
        );
        $statement->execute([$email]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findActiveById(string $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.email, u.active, r.label AS role
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? AND u.active = TRUE'
        );
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findAll(): array
    {
        return $this->pdo->query(
            'SELECT u.id, u.email, u.active, r.label AS role
             FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function toggleActive(string $id, int $actorId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare('UPDATE users SET active = NOT active WHERE id = ?');
            $statement->execute([$id]);
            $changed = $statement->rowCount() > 0;
            if ($changed) {
                (new AuditLogRepository($this->pdo))->record('STATUS_CHANGED', $actorId, 'USER', (int) $id);
            }
            $this->pdo->commit();
            return $changed;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }
}
