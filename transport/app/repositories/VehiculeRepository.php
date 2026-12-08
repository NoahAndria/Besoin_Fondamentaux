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
            'SELECT v.id, v.immatriculation, m.libelle AS marque, c.label AS categorie, v.wifi, v.disponible, v.nombre_places
             FROM vehicule v JOIN marque m ON m.id = v.id_marque
             JOIN categorie c ON c.id = v.id_categorie WHERE v.deleted_at IS NULL ORDER BY v.id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, immatriculation, id_marque, id_categorie, wifi, disponible, nombre_places FROM vehicule WHERE id = ? AND deleted_at IS NULL');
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

    public function create(string $plate, int $marque, int $category, int $wifi, int $available, int $places): void
    {
        $statement = $this->pdo->prepare('INSERT INTO vehicule (immatriculation, id_marque, id_categorie, wifi, disponible, nombre_places) VALUES (?, ?, ?, ?, ?, ?)');
        $statement->execute([$plate, $marque, $category, $wifi, $available, $places]);
    }

    public function update(string $id, string $plate, int $marque, int $category, int $wifi, int $available, int $places): bool
    {
        $statement = $this->pdo->prepare("
            UPDATE vehicule
            SET immatriculation = :plate, id_marque = :marque, id_categorie = :categorie,
                wifi = :wifi, disponible = :disponible, nombre_places = :places
            WHERE id = :id AND deleted_at IS NULL AND NOT EXISTS (
                SELECT 1 FROM circuit_vehicule d JOIN reservation r ON r.id_depart = d.id
                WHERE d.id_vehicule = vehicule.id AND d.depart > datetime('now', '+3 hours')
                    AND r.statut = 'envoye'
                GROUP BY d.id HAVING SUM(r.nombre_places) > :places
            )
        ");
        $statement->bindValue(':plate', $plate);
        $statement->bindValue(':marque', $marque, PDO::PARAM_INT);
        $statement->bindValue(':categorie', $category, PDO::PARAM_INT);
        $statement->bindValue(':wifi', $wifi, PDO::PARAM_INT);
        $statement->bindValue(':disponible', $available, PDO::PARAM_INT);
        $statement->bindValue(':places', $places, PDO::PARAM_INT);
        $statement->bindValue(':id', $id);
        $statement->execute();
        return $statement->rowCount() > 0;
    }
}
