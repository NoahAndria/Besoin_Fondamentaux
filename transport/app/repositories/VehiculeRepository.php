<?php

namespace app\repositories;

use PDO;

class VehiculeRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findAll(): array
    {
        return $this->pdo->query(
            'SELECT v.id, v.immatriculation, m.libelle AS marque, c.label AS categorie, v.wifi, v.disponible
             FROM vehicule v JOIN marque m ON m.id = v.id_marque
             JOIN categorie c ON c.id = v.id_categorie ORDER BY v.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, immatriculation, id_marque, id_categorie, wifi, disponible FROM vehicule WHERE id = ?');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function findMarques(): array
    {
        return $this->pdo->query('SELECT id, libelle FROM marque ORDER BY libelle')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findCategories(): array
    {
        return $this->pdo->query('SELECT id, label FROM categorie ORDER BY label')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(string $plate, int $marque, int $category, int $wifi, int $available): void
    {
        $statement = $this->pdo->prepare('INSERT INTO vehicule (immatriculation, id_marque, id_categorie, wifi, disponible) VALUES (?, ?, ?, ?, ?)');
        $statement->execute([$plate, $marque, $category, $wifi, $available]);
    }

    public function update(string $id, string $plate, int $marque, int $category, int $wifi, int $available): bool
    {
        $statement = $this->pdo->prepare('UPDATE vehicule SET immatriculation = ?, id_marque = ?, id_categorie = ?, wifi = ?, disponible = ? WHERE id = ?');
        $statement->execute([$plate, $marque, $category, $wifi, $available, $id]);
        return $statement->rowCount() > 0;
    }
}
