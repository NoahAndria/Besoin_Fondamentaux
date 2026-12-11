<?php

namespace app\repositories;

use PDO;

class ClientRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByTel(string $tel): ?array
    {
        $statement = $this->pdo->prepare('SELECT id FROM client WHERE tel = ?');
        $statement->execute([$tel]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findByMail(string $mail): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, nom, tel, mail, mdp_hash FROM client WHERE mail = ?');
        $statement->execute([$mail]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, nom, tel, mail FROM client WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(string $name, string $tel, string $passwordHash, string $mail): ?array
    {
        $statement = $this->pdo->prepare('
            INSERT INTO client (nom, tel, mdp_hash, mail) VALUES (?, ?, ?, ?)
            ON CONFLICT DO NOTHING
        ');
        $statement->execute([$name, $tel, $passwordHash, $mail]);
        return $statement->rowCount() === 1 ? $this->findById($this->pdo->lastInsertId()) : null;
    }
    
    public function findAll(): array
    {
        return $this->pdo->query('SELECT id, nom, tel, mail FROM client ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function update(string $id, string $name, string $tel, ?string $mail = null): bool
    {
        $statement = $this->pdo->prepare('UPDATE client
            SET nom = :nom, tel = :tel, mail = COALESCE(mail, :mail)
            WHERE id = :id AND (:mail IS NULL OR mail IS NULL)');
        $statement->execute(['nom' => $name, 'tel' => $tel, 'mail' => $mail, 'id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function findPasswordHash(string $id): ?string
    {
        $statement = $this->pdo->prepare('SELECT mdp_hash FROM client WHERE id = ?');
        $statement->execute([$id]);
        $hash = $statement->fetchColumn();
        return $hash === false ? null : $hash;
    }

    public function updatePassword(string $id, string $oldHash, string $newHash): bool
    {
        $statement = $this->pdo->prepare('UPDATE client SET mdp_hash = ? WHERE id = ? AND mdp_hash = ?');
        $statement->execute([$newHash, $id, $oldHash]);
        return $statement->rowCount() === 1;
    }
}
