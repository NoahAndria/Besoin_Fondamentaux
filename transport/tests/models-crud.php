<?php

require_once __DIR__ . '/../vendor/autoload.php';

(function () {
    $savedApp = Flight::app();
    Flight::setEngine(new flight\Engine());
    try {
        Flight::app()->path(dirname(__DIR__));
        $db = new flight\database\SimplePdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $db->exec(file_get_contents(__DIR__ . '/../sql/schema.sql'));
        Flight::map('db', function () use ($db) { return $db; });

        $expectException = static function (string $exceptionClass, callable $action): void {
            try {
                $action();
            } catch (Throwable $exception) {
                assert($exception instanceof $exceptionClass, get_class($exception) . ': ' . $exception->getMessage());
                return;
            }
            assert(false, 'Expected ' . $exceptionClass);
        };

        $cases = [
            'Role' => [fn($ids) => ['label' => 'USER'], ['label' => 'ADMIN']],
            'User' => [fn($ids) => [
                'email' => 'user@example.com', 'password_hash' => 'test-hash', 'role_id' => $ids['Role'], 'active' => false,
            ], ['email' => 'updated@example.com', 'active' => true]],
            'AuditLog' => [fn($ids) => ['action_code' => 'TEST'], ['action_code' => 'UPDATED', 'acteur_id' => 1]],
            'Task' => [fn($ids) => ['title' => "'; DROP TABLE tasks; --"], ['title' => 'Updated task']],
            'TaskDetail' => [fn($ids) => [
                'task_id' => $ids['Task'], 'description' => 'Detail',
            ], ['description' => 'Updated detail', 'completion_date' => '2026-12-20']],
            'Client' => [fn($ids) => [
                'nom' => "O'Brien", 'tel' => '0300000001', 'mdp_hash' => 'test-hash', 'mail' => null,
            ], ['nom' => 'Updated client', 'mail' => 'client@example.com']],
            'PasswordResetToken' => [fn($ids) => [
                'user_id' => $ids['Client'], 'token_hash' => 'test-token', 'expires_at' => '2026-12-20 12:00:00',
            ], ['used_at' => '2026-12-19 12:00:00']],
            'Marque' => [fn($ids) => ['libelle' => 'Toyota'], ['libelle' => 'Hyundai']],
            'Categorie' => [fn($ids) => ['label' => 'Simple'], ['label' => 'Premium']],
            'Circuit' => [fn($ids) => [
                'label' => 'Tana', 'duree_estimee_minutes' => 60, 'prix_ar' => 0,
            ], ['label' => 'Tana → Antsirabe', 'prix_ar' => 20000]],
            'Vehicule' => [fn($ids) => [
                'immatriculation' => 'BUS-01', 'id_marque' => $ids['Marque'], 'id_categorie' => $ids['Categorie'],
            ], ['wifi' => true, 'disponible' => false, 'nombre_places' => 14]],
            'CircuitVehicule' => [fn($ids) => [
                'id_vehicule' => $ids['Vehicule'], 'id_circuit' => $ids['Circuit'], 'depart' => '2026-12-20 08:00:00',
            ], ['depart' => '2026-12-21 08:00:00']],
            'Reservation' => [fn($ids) => [
                'id_reserveur' => $ids['Client'], 'id_depart' => $ids['CircuitVehicule'], 'dateReservation' => '2026-12-19 12:00:00',
            ], ['nombre_places' => 2, 'statut' => 'annule']],
        ];

        $ids = [];
        foreach ($cases as $name => [$fixture, $changes]) {
            $class = 'app\\models\\' . $name;
            foreach (['lister', 'trouver', 'creer', 'modifier', 'supprimer'] as $method) {
                $reflection = new ReflectionMethod($class, $method);
                assert($reflection->isPublic() && $reflection->isStatic());
                assert($reflection->getFileName() === (new ReflectionClass($class))->getFileName());
            }
            $data = $fixture($ids);
            assert($class::lister() === []);
            assert($class::trouver(999) === null);
            assert($class::modifier(999, $changes) === false);
            assert($class::supprimer(999) === false);

            $id = $class::creer($data);
            assert(is_int($id) && $id > 0);
            $row = $class::trouver($id);
            assert($row['id'] === $id);
            foreach ($data as $column => $value) {
                assert($row[$column] === (is_bool($value) ? (int) $value : $value), $name . '.' . $column);
            }
            assert($class::lister() === [$row]);
            assert($class::modifier($id, $changes));
            $expectedChanges = array_map(fn($value) => is_bool($value) ? (int) $value : $value, $changes);
            $updated = array_replace($row, $expectedChanges);
            assert($class::trouver($id) === $updated, $name . ' must update only the supplied fields.');

            $firstColumn = array_key_first($data);
            foreach ([[], ['id' => $id], ['unknown' => 'x'], ['label = NULL; --' => 'x'],
                [$firstColumn => ['x']], [$firstColumn => new stdClass()]] as $invalid) {
                $expectException(InvalidArgumentException::class, fn() => $class::creer($invalid));
                $expectException(InvalidArgumentException::class, fn() => $class::modifier($id, $invalid));
            }
            $expectException(PDOException::class, fn() => $class::creer(array_replace($data, [$firstColumn => null])));
            $expectException(PDOException::class, fn() => $class::modifier($id, [$firstColumn => null]));
            assert($class::lister() === [$updated], $name . ' must preserve data after a rejected write.');

            assert($class::supprimer($id));
            assert($class::trouver($id) === null && $class::lister() === []);
            assert($class::supprimer($id) === false);
            $ids[$name] = $class::creer($data);
        }

        assert(app\models\Reservation::trouver($ids['Reservation'])['statut'] === 'envoye');
        assert(app\models\Reservation::trouver($ids['Reservation'])['nombre_places'] === 1);
        $reservationData = $cases['Reservation'][0]($ids);
        $cancelledId = app\models\Reservation::creer($reservationData + ['statut' => 'annule']);
        $thirdId = app\models\Reservation::creer($reservationData);
        $reservations = app\models\Reservation::lister();
        assert(array_column($reservations, 'id') === [$ids['Reservation'], $cancelledId, $thirdId]);
        assert(app\models\Reservation::compter() === 3);
        assert(app\models\Reservation::compter('envoye') === 2);
        assert(app\models\Reservation::compter('annule') === 1);
        assert(app\models\Reservation::lister('annule') === [$reservations[1]]);
        assert(app\models\Reservation::lister(null, 1, 1) === [$reservations[1]]);
        assert(app\models\Reservation::lister('envoye', 1, 1) === [$reservations[2]]);
        assert(app\models\Reservation::lister(null, null, 2) === $reservations);
        assert(app\models\Reservation::lister(null, 0) === []);
        assert(app\models\Reservation::lister(null, 1, 3) === []);
        foreach (['', 'inconnu', "envoye' OR 1=1 --"] as $statut) {
            assert(app\models\Reservation::lister($statut) === []);
            assert(app\models\Reservation::compter($statut) === 0);
        }
        $expectException(InvalidArgumentException::class, fn() => app\models\Reservation::lister(null, -1));
        $expectException(InvalidArgumentException::class, fn() => app\models\Reservation::lister(null, 1, -1));
        assert(app\models\Reservation::supprimer($cancelledId));
        assert(app\models\Reservation::supprimer($thirdId));
        assert(app\models\Vehicule::trouver($ids['Vehicule'])['wifi'] === 0);
        assert(app\models\Vehicule::trouver($ids['Vehicule'])['disponible'] === 1);
        assert(preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z\z/',
            app\models\AuditLog::trouver($ids['AuditLog'])['date_action']) === 1);
        assert(app\models\TaskDetail::modifier($ids['TaskDetail'], ['completion_date' => null]));
        assert(app\models\TaskDetail::trouver($ids['TaskDetail'])['completion_date'] === null);

        $expectException(PDOException::class, fn() => app\models\Role::supprimer($ids['Role']));
        $expectException(PDOException::class, fn() => app\models\Client::supprimer($ids['Client']));
        $expectException(PDOException::class, fn() => app\models\Reservation::modifier($ids['Reservation'], ['id_depart' => 999]));
        $expectException(PDOException::class, fn() => app\models\Circuit::modifier($ids['Circuit'], ['prix_ar' => -1]));
        $expectException(PDOException::class, fn() => app\models\CircuitVehicule::modifier($ids['CircuitVehicule'], ['depart' => 'invalid']));
        assert(app\models\Role::trouver($ids['Role']) !== null);
        assert(app\models\Client::trouver($ids['Client']) !== null);
        assert(app\models\Task::supprimer($ids['Task']));
        assert(app\models\TaskDetail::trouver($ids['TaskDetail']) === null);
        assert(app\models\Reservation::supprimer($ids['Reservation']));
        assert(app\models\Reservation::compter() === 0);
        assert(app\models\Client::supprimer($ids['Client']));
        assert(app\models\PasswordResetToken::trouver($ids['PasswordResetToken']) === null);
        assert($db->query('PRAGMA foreign_key_check')->fetchAll() === []);
    } finally {
        Flight::setEngine($savedApp);
    }
})();

echo "CRUD tests passed for all 13 models.\n";
