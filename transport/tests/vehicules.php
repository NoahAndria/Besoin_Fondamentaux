<?php

// Runs from smoke.php against its isolated, seeded database.
$savedSession = $_SESSION;
$routes = [['GET', '/backoffice/vehicules'], ['GET', '/backoffice/vehicules/create'],
    ['POST', '/backoffice/vehicules/create'], ['GET', '/backoffice/vehicules/1/edit'],
    ['POST', '/backoffice/vehicules/1/edit']];
foreach ([[], ['client' => ['id' => 1]]] as $session) {
    $_SESSION = $session;
    foreach ($routes as [$method, $url]) {
        assert(request($method, $url)[1]['Location'] === '/backoffice/login');
    }
}
foreach ([$savedSession, $adminSession] as $session) {
    $_SESSION = $session;
    [$status, $headers, $body] = request('GET', '/backoffice/vehicules');
    assert($status === 200 && $headers['Cache-Control'] === 'no-store');
    assert(strpos($body, 'href="/backoffice/vehicules/create"') !== false);
    assert(strpos($body, 'href="/backoffice/vehicules"') !== false);
    assert(strpos($body, 'BUS-DEMO-01') !== false && strpos($body, 'Mercedes-Benz') !== false);
    assert(strpos($body, 'Premium') !== false && strpos($body, 'href="/backoffice/vehicules/1/edit"') !== false);
    [$status, , $body] = request('GET', '/backoffice/vehicules/create');
    assert($status === 200 && strpos($body, 'Toyota') !== false && strpos($body, 'Simple') !== false);
}
$_SESSION = $savedSession;
$original = app\models\Vehicule::findById('1');
$assignments = $db->query('SELECT * FROM circuit_vehicule WHERE id_vehicule = 1')->fetchAll(PDO::FETCH_ASSOC);
$reservationQuery = 'SELECT r.* FROM reservation r JOIN circuit_vehicule d ON d.id = r.id_depart WHERE d.id_vehicule = 1';
$reservations = $db->query($reservationQuery)->fetchAll(PDO::FETCH_ASSOC);
$count = count(app\models\Vehicule::findAll());
$valid = ['immatriculation' => 'BUS-NEW-05', 'id_marque' => '2', 'id_categorie' => '1', 'wifi' => '0', 'disponible' => '1', 'nombre_places' => '16'];
foreach (['/backoffice/vehicules/create', '/backoffice/vehicules/1/edit'] as $url) {
    assert(request('POST', $url, $valid)[0] === 403);
    assert(request('POST', $url, $valid + ['csrf_token' => 'bad'])[0] === 403);
}
foreach ([['immatriculation' => '   '], ['immatriculation' => ['bad']], ['immatriculation' => str_repeat('a', 201)],
    ['immatriculation' => "bad\nplate"], ['immatriculation' => "bad\xFFplate"], ['id_marque' => '0'],
    ['id_marque' => '999'], ['id_marque' => '1.5'], ['id_marque' => ['bad']], ['id_categorie' => '-1'],
    ['id_categorie' => '999'], ['id_categorie' => ['bad']], ['id_categorie' => '999999999999999999999999'],
    ['wifi' => '2'], ['wifi' => 'yes'], ['wifi' => ['bad']], ['disponible' => '-1'],
    ['disponible' => ['bad']], ['disponible' => null], ['nombre_places' => '0'],
    ['nombre_places' => '1.5'], ['nombre_places' => ['9']], ['nombre_places' => null]] as $invalid) {
    foreach (['/backoffice/vehicules/create', '/backoffice/vehicules/1/edit'] as $url) {
        assert(request('POST', $url, array_replace($valid, $invalid) + ['csrf_token' => $_SESSION['csrf_token']])[0] === 422);
    }
    assert(count(app\models\Vehicule::findAll()) === $count && app\models\Vehicule::findById('1') === $original);
}
assert(request('POST', '/backoffice/vehicules/create', ['csrf_token' => $_SESSION['csrf_token']])[0] === 422);
$duplicate = array_replace($valid, ['immatriculation' => strtolower($original['immatriculation'])]);
$response = request('POST', '/backoffice/vehicules/create', $duplicate + ['csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 422 && strpos($response[2], 'Un véhicule porte déjà cette immatriculation.') !== false);
assert(count(app\models\Vehicule::findAll()) === $count);

$response = request('POST', '/backoffice/vehicules/create', array_replace($valid, ['immatriculation' => '  ' . $valid['immatriculation'] . '  ']) + ['csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 303 && $response[1]['Location'] === '/backoffice/vehicules');
$newId = (string) $db->lastInsertId();
assert(count(app\models\Vehicule::findAll()) === $count + 1);
assert(app\models\Vehicule::findById($newId) === ['id' => (int) $newId, 'immatriculation' => 'BUS-NEW-05', 'id_marque' => 2, 'id_categorie' => 1, 'wifi' => 0, 'disponible' => 1, 'nombre_places' => 16]);
$body = request('GET', '/backoffice/vehicules/' . $newId . '/edit')[2];
assert(strpos($body, 'value="BUS-NEW-05"') !== false && strpos($body, 'value="2" selected>Toyota') !== false);
assert(strpos($body, 'action="/backoffice/vehicules/' . $newId . '/edit"') !== false);
$response = request('POST', '/backoffice/vehicules/1/edit', array_replace($valid, ['immatriculation' => 'bus-new-05']) + ['csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 422 && app\models\Vehicule::findById('1') === $original);

$edited = ['immatriculation' => '<script>alert(1)</script>', 'id_marque' => '3', 'id_categorie' => '2', 'wifi' => '0', 'disponible' => '0', 'nombre_places' => '18'];
$response = request('POST', '/backoffice/vehicules/1/edit', array_replace($edited, ['nombre_places' => '1']) + ['csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 422 && app\models\Vehicule::findById('1') === $original);
foreach ([1, 2] as $attempt) {
    $response = request('POST', '/backoffice/vehicules/1/edit', $edited + ['csrf_token' => $_SESSION['csrf_token']]);
    assert($response[0] === 303 && $response[1]['Location'] === '/backoffice/vehicules');
}
assert(app\models\Vehicule::findById('1') === ['id' => 1, 'immatriculation' => $edited['immatriculation'], 'id_marque' => 3, 'id_categorie' => 2, 'wifi' => 0, 'disponible' => 0, 'nombre_places' => 18]);
foreach (['/backoffice/vehicules', '/backoffice/vehicules/1/edit'] as $url) {
    $body = request('GET', $url)[2];
    assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false && strpos($body, '<script>') === false);
}
assert(strpos($body, 'value="3" selected>Hyundai') !== false && strpos($body, 'value="2" selected>Premium') !== false);
assert(preg_match('/id="wifi"[^>]*>\s*<option value="0" selected>/', $body) === 1);
assert(preg_match('/id="available"[^>]*>\s*<option value="0" selected>/', $body) === 1);
assert($db->query('SELECT * FROM circuit_vehicule WHERE id_vehicule = 1')->fetchAll(PDO::FETCH_ASSOC) === $assignments);
assert($db->query($reservationQuery)->fetchAll(PDO::FETCH_ASSOC) === $reservations);
assert($db->query('PRAGMA foreign_key_check')->fetchAll() === []);
assert(request('GET', '/backoffice/vehicules/999/edit')[0] === 404);
assert(request('POST', '/backoffice/vehicules/999/edit', $valid + ['csrf_token' => $_SESSION['csrf_token']])[0] === 404);
assert(request('GET', '/backoffice/vehicules/not-a-number/edit')[0] === 404);
$body = Flight::view()->fetch('vehicules/index', ['vehicules' => []]);
assert(strpos($body, 'Aucun véhicule pour le moment.') !== false && strpos($body, '<table>') === false);
echo "Vehicle creation, listing, editing, validation and access tests passed.\n";
