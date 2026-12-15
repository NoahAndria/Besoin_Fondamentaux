<?php

// Runs from smoke.php against a fresh, isolated database.
$savedSession = $_SESSION;
$db = new flight\database\SimplePdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../sql/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../sql/seed.sql'));
assert((int) $db->query("SELECT COUNT(*) FROM reservation WHERE statut = 'envoye'")->fetchColumn() === 3);
foreach (['invalide', null] as $status) {
    try {
        $statement = $db->prepare('UPDATE reservation SET statut = ? WHERE id = 1');
        $statement->execute([$status]);
        assert(false, 'Only envoye and annule are allowed.');
    } catch (PDOException $exception) {
        assert($exception->getCode() === '23000');
    }
}
foreach ([[], ['client' => ['id' => 1]]] as $session) {
    $_SESSION = $session;
    assert(request('GET', '/backoffice/reservations')[1]['Location'] === '/backoffice/login');
    assert(request('POST', '/backoffice/reservations/1/annuler', ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/backoffice/login');
}
foreach ([$savedSession, $adminSession] as $session) {
    $_SESSION = $session;
    [$status, $headers, $body] = request('GET', '/backoffice/reservations');
    assert($status === 200 && $headers['Cache-Control'] === 'no-store');
    assert(strpos($body, 'href="/backoffice/reservations"') !== false);
    assert(strpos($body, 'Client Démo A') !== false && strpos($body, '0300000002') !== false);
    assert(strpos($body, 'Tana → Majunga') !== false && strpos($body, 'BUS-DEMO-01') !== false);
    assert(strpos($body, 'Envoyée') !== false && substr_count($body, '/annuler"') === 3);
    assert(strpos($body, 'mdp_hash') === false && strpos($body, 'confirmation_token') === false);
}
$_SESSION = $savedSession;
$original = $db->query('SELECT * FROM reservation WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
$other = $db->query('SELECT * FROM reservation WHERE id = 2')->fetch(PDO::FETCH_ASSOC);
assert((int) app\models\CircuitVehicule::findById('1')['places_restantes'] === 12);
assert(request('GET', '/backoffice/reservations/1/annuler')[0] === 405);
assert(request('POST', '/backoffice/reservations/1/annuler')[0] === 403);
assert(request('POST', '/backoffice/reservations/1/annuler', ['csrf_token' => 'bad'])[0] === 403);
assert($db->query('SELECT * FROM reservation WHERE id = 1')->fetch(PDO::FETCH_ASSOC) === $original);
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === 0);
$form = ['csrf_token' => $_SESSION['csrf_token']];
foreach ([1, 2] as $attempt) {
    $response = request('POST', '/backoffice/reservations/1/annuler', $form + ['statut' => 'envoye', 'id' => '2']);
    assert($response[0] === 303 && $response[1]['Location'] === '/backoffice/reservations');
    assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === 0);
}
assert($db->query('SELECT * FROM reservation WHERE id = 1')->fetch(PDO::FETCH_ASSOC) === array_replace($original, ['statut' => 'annule']));
assert($db->query('SELECT * FROM reservation WHERE id = 2')->fetch(PDO::FETCH_ASSOC) === $other);
assert((int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn() === 3);
assert((int) app\models\CircuitVehicule::findById('1')['places_restantes'] === 13);
assert((int) array_column(app\models\CircuitVehicule::findUpcoming(), null, 'id')[1]['places_restantes'] === 13);
assert(request('POST', '/backoffice/reservations/999/annuler', $form)[0] === 404);
assert(request('POST', '/backoffice/reservations/not-a-number/annuler', $form)[0] === 404);
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === 0);
$body = request('GET', '/backoffice/reservations')[2];
assert(strpos($body, 'Annulée') !== false && strpos($body, 'action="/backoffice/reservations/1/annuler"') === false);

$token = str_repeat('a', 32);
assert(app\models\Reservation::reserve('1', 1, 13, $token));
assert(app\models\Reservation::reserve('1', 1, 13, $token));
$newId = (string) $db->lastInsertId();
assert((int) app\models\CircuitVehicule::findById('1')['places_restantes'] === 0);
assert(!app\models\Reservation::reserve('1', 2, 1, str_repeat('b', 32)));
assert(!app\models\Vehicule::update('1', 'BUS-DEMO-01', 1, 2, 1, 1, 1));
assert(request('POST', '/backoffice/reservations/' . $newId . '/annuler', $form)[0] === 303);
assert((int) app\models\CircuitVehicule::findById('1')['places_restantes'] === 13);
assert(!app\models\Reservation::reserve('1', 1, 13, $token));
assert(app\models\Reservation::reserve('1', 1, 13, str_repeat('b', 32)));
assert(request('POST', '/backoffice/reservations/' . $db->lastInsertId() . '/annuler', $form)[0] === 303);
assert(app\models\Vehicule::update('1', 'BUS-DEMO-01', 1, 2, 1, 1, 1));

$db->exec("CREATE TEMP TRIGGER reject_audit BEFORE INSERT ON AuditLog BEGIN SELECT RAISE(ABORT, 'Audit unavailable'); END");
$_SESSION = $adminSession;
assert(request('POST', '/backoffice/reservations/3/annuler', ['csrf_token' => $_SESSION['csrf_token']])[0] === 303);
assert($db->query('SELECT statut FROM reservation WHERE id = 3')->fetchColumn() === 'annule');
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === 0);
$db->exec('DROP TRIGGER reject_audit');

$db->exec("UPDATE client SET nom = '<script>alert(1)</script>' WHERE id = 1");
$body = request('GET', '/backoffice/reservations')[2];
assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false && strpos($body, '<script>') === false);
$_SESSION = ['client' => ['id' => 1]];
$body = request('GET', '/client/reservations')[2];
assert(strpos($body, 'Statut : Annulée') !== false && strpos($body, 'Réservation n° 1') !== false);
assert(request('POST', '/client/departs/1/reserver', ['places' => '13', 'confirmation_token' => $token, 'csrf_token' => $_SESSION['csrf_token']])[0] === 409);
$_SESSION = $savedSession;
$body = Flight::view()->fetch('reservations/index', ['reservations' => []]);
assert(strpos($body, 'Aucune réservation pour le moment.') !== false && strpos($body, '<table>') === false);
assert($db->query('PRAGMA foreign_key_check')->fetchAll() === []);
echo "Reservation statuses, backoffice cancellation and released capacity tests passed.\n";
