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
        $statement = $this->pdo->prepare('SELECT id, nom, tel, mdp_hash FROM client WHERE tel = ?');
        $statement->execute([$tel]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, nom, tel FROM client WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
