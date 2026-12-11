<?php

namespace app\repositories;

use PDO;
use Throwable;

class PasswordResetRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function issue(int $clientId, string $tokenHash, string $expiresAt): void
    {
        $statement = $this->pdo->prepare('UPDATE password_reset_token SET expires_at = CURRENT_TIMESTAMP
            WHERE user_id = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP');
        $statement->execute([$clientId]);

        $statement = $this->pdo->prepare('INSERT INTO password_reset_token (user_id, token_hash, expires_at)
            VALUES (?, ?, ?)');
        $statement->execute([$clientId, $tokenHash, $expiresAt]);
    }

    public function isActive(string $tokenHash): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM password_reset_token
            WHERE token_hash = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP');
        $statement->execute([$tokenHash]);
        return (bool) $statement->fetchColumn();
    }

    public function complete(string $tokenHash, string $passwordHash): bool
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare('UPDATE password_reset_token SET used_at = CURRENT_TIMESTAMP
                WHERE token_hash = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP');
            $statement->execute([$tokenHash]);
            if ($statement->rowCount() !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $statement = $this->pdo->prepare('UPDATE client SET mdp_hash = ?
                WHERE id = (SELECT user_id FROM password_reset_token WHERE token_hash = ?)');
            $statement->execute([$passwordHash, $tokenHash]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }
}
