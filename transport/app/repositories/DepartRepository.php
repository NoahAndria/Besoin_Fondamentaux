<?php

namespace app\repositories;

use PDO;

class DepartRepository
{
    private PDO $pdo;

    public const SORTS = [
        'date' => 'd.depart ASC',
        'date_desc' => 'd.depart DESC',
        'prix' => 'c.prix_ar ASC',
        'prix_desc' => 'c.prix_ar DESC',
    ];

    private const DEPARTS = "
        SELECT d.id, d.depart, c.label AS circuit, c.duree_estimee_minutes, c.prix_ar,
               v.immatriculation, v.wifi, v.disponible, v.nombre_places, m.libelle AS marque, ca.label AS categorie,
               MAX(0, v.nombre_places - COALESCE(
                   (SELECT SUM(r.nombre_places) FROM reservation r WHERE r.id_depart = d.id AND r.statut = 'envoye'), 0
               )) AS places_restantes,
               d.depart > datetime('now', '+3 hours') AS a_venir,
               (c.deleted_at IS NOT NULL OR v.deleted_at IS NOT NULL) AS archive
        FROM circuit_vehicule d
        JOIN circuit c ON c.id = d.id_circuit
        JOIN vehicule v ON v.id = d.id_vehicule
        JOIN marque m ON m.id = v.id_marque
        JOIN categorie ca ON ca.id = v.id_categorie";

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findUpcoming(array $filters = []): array
    {
        $sql = self::DEPARTS . " WHERE d.depart > datetime('now', '+3 hours') AND v.disponible = 1";
        $params = [];
        foreach (['categorie' => 'v.id_categorie', 'circuit' => 'd.id_circuit'] as $field => $column) {
            if (($filters[$field] ?? '') !== '') {
                $sql .= ' AND ' . $column . ' = :' . $field;
                $params[$field] = $filters[$field];
            }
        }
        if (($filters['recherche'] ?? '') !== '') {
            $sql .= " AND (c.label LIKE :recherche ESCAPE '!' OR m.libelle LIKE :recherche ESCAPE '!' OR v.immatriculation LIKE :recherche ESCAPE '!')";
            $params['recherche'] = '%' . strtr($filters['recherche'], ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        }
        $order = self::SORTS[$filters['tri'] ?? 'date'] ?? self::SORTS['date'];
        $statement = $this->pdo->prepare($sql . ' ORDER BY ' . $order . ', d.depart ASC, d.id ASC');
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(string $id): ?array
    {
        $statement = $this->pdo->prepare(self::DEPARTS . ' WHERE d.id = ?');
        $statement->execute([$id]);
        return $statement->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function reservationsForClient(int $clientId): array
    {
        $statement = $this->pdo->prepare("
            SELECT r.id, r.id_depart, r.nombre_places, r.dateReservation, r.statut,
                   d.depart, c.label AS circuit, ca.label AS categorie
            FROM reservation r
            JOIN circuit_vehicule d ON d.id = r.id_depart
            JOIN circuit c ON c.id = d.id_circuit
            JOIN vehicule v ON v.id = d.id_vehicule
            JOIN categorie ca ON ca.id = v.id_categorie
            WHERE r.id_reserveur = ?
            ORDER BY d.depart > datetime('now', '+3 hours') DESC, d.depart, r.id DESC
        ");
        $statement->execute([$clientId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findAllReservations(): array
    {
        return $this->pdo->query("
            SELECT r.id, r.nombre_places, r.dateReservation, r.statut,
                   cl.nom, cl.tel, d.depart, c.label AS circuit, v.immatriculation
            FROM reservation r
            JOIN client cl ON cl.id = r.id_reserveur
            JOIN circuit_vehicule d ON d.id = r.id_depart
            JOIN circuit c ON c.id = d.id_circuit
            JOIN vehicule v ON v.id = d.id_vehicule
            ORDER BY r.dateReservation DESC, r.id DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }

    // shortcut: booking prices are not stored, snapshot unit prices when historical revenue must remain fixed.
    public function dashboardStats(): array
    {
        return $this->pdo->query("
            SELECT COUNT(*) AS total_reservations,
                   COUNT(CASE WHEN date(r.dateReservation) = date('now', '+3 hours') THEN 1 END) AS reservations_du_jour,
                   COALESCE(SUM(CASE WHEN r.statut = 'envoye' THEN r.nombre_places * c.prix_ar ELSE 0 END), 0) AS chiffre_affaires,
                   date('now', '+3 hours') AS jour
            FROM reservation r
            JOIN circuit_vehicule d ON d.id = r.id_depart
            JOIN circuit c ON c.id = d.id_circuit
        ")->fetch(PDO::FETCH_ASSOC);
    }

    public function cancelReservation(string $id): bool
    {
        $statement = $this->pdo->prepare("UPDATE reservation SET statut = 'annule' WHERE id = ?");
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }

    public function reserve(string $id, int $clientId, int $places, string $token): bool
    {
        // SQLite sérialise les écritures. Le contrôle et l'insertion partagent la même instruction.
        $statement = $this->pdo->prepare("
            INSERT INTO reservation (id_reserveur, id_depart, nombre_places, confirmation_token, dateReservation)
            SELECT :client, d.id, :places, :token, datetime('now', '+3 hours')
            FROM circuit_vehicule d
            JOIN circuit c ON c.id = d.id_circuit
            JOIN vehicule v ON v.id = d.id_vehicule
            WHERE d.id = :depart AND v.disponible = 1 AND d.depart > datetime('now', '+3 hours')
                AND c.deleted_at IS NULL AND v.deleted_at IS NULL
                AND :places BETWEEN 1 AND v.nombre_places - COALESCE(
                    (SELECT SUM(r.nombre_places) FROM reservation r WHERE r.id_depart = d.id AND r.statut = 'envoye'), 0
                )
            ON CONFLICT (confirmation_token) DO NOTHING
        ");
        $statement->bindValue(':client', $clientId, PDO::PARAM_INT);
        $statement->bindValue(':places', $places, PDO::PARAM_INT);
        $statement->bindValue(':token', $token);
        $statement->bindValue(':depart', $id);
        $statement->execute();
        if ($statement->rowCount() === 1) {
            return true;
        }

        // Une confirmation répétée après la première insertion redirige vers la même réservation.
        $statement = $this->pdo->prepare("
            SELECT 1 FROM reservation
            WHERE confirmation_token = ? AND id_reserveur = ? AND id_depart = ? AND nombre_places = ?
                AND statut = 'envoye'
        ");
        $statement->execute([$token, $clientId, $id, $places]);
        return (bool) $statement->fetchColumn();
    }
}
