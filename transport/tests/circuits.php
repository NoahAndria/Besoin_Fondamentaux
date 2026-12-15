<?php

// Runs from smoke.php against its isolated, seeded database.
$savedSession = $_SESSION;
$routes = [['GET', '/backoffice/circuits'], ['GET', '/backoffice/circuits/create'],
    ['POST', '/backoffice/circuits/create'], ['GET', '/backoffice/circuits/1/edit'],
    ['POST', '/backoffice/circuits/1/edit']];
foreach ([[], ['client' => ['id' => 1]]] as $session) {
    $_SESSION = $session;
    foreach ($routes as [$method, $url]) {
        assert(request($method, $url)[1]['Location'] === '/backoffice/login');
    }
}
foreach ([$savedSession, $adminSession] as $session) {
    $_SESSION = $session;
    [$status, $headers, $body] = request('GET', '/backoffice/circuits');
    assert($status === 200 && $headers['Cache-Control'] === 'no-store');
    assert(strpos($body, 'href="/backoffice/circuits/create"') !== false);
    assert(strpos($body, 'href="/backoffice/circuits"') !== false);
    assert(strpos($body, 'Tana → Majunga') !== false);
    assert(strpos($body, 'href="/backoffice/circuits/1/edit"') !== false);
    assert(request('GET', '/backoffice/circuits/create')[0] === 200);
}
$_SESSION = $savedSession;
$original = app\models\Circuit::findById('1');
$assignments = $db->query('SELECT * FROM circuit_vehicule WHERE id_circuit = 1')->fetchAll(PDO::FETCH_ASSOC);
$reservationQuery = 'SELECT r.* FROM reservation r JOIN circuit_vehicule d ON d.id = r.id_depart WHERE d.id_circuit = 1';
$reservations = $db->query($reservationQuery)->fetchAll(PDO::FETCH_ASSOC);
$count = count(app\models\Circuit::findAll());
$valid = ['label' => 'Tana → Fianarantsoa', 'duree_estimee_minutes' => '360', 'prix_ar' => '0'];
foreach (['/backoffice/circuits/create', '/backoffice/circuits/1/edit'] as $url) {
    assert(request('POST', $url, $valid)[0] === 403);
    assert(request('POST', $url, $valid + ['csrf_token' => 'bad'])[0] === 403);
}
foreach ([['label' => '   '], ['label' => ['bad']], ['label' => str_repeat('a', 201)],
    ['label' => "bad\nname"], ['label' => "bad\xFFname"], ['duree_estimee_minutes' => '0'],
    ['duree_estimee_minutes' => '-1'], ['duree_estimee_minutes' => '1.5'],
    ['duree_estimee_minutes' => '999999999999999999999999'], ['duree_estimee_minutes' => ['bad']],
    ['prix_ar' => '-1'], ['prix_ar' => '1.5'], ['prix_ar' => '1e3'],
    ['prix_ar' => '999999999999999999999999'], ['prix_ar' => ['bad']], ['prix_ar' => null]] as $invalid) {
    foreach (['/backoffice/circuits/create', '/backoffice/circuits/1/edit'] as $url) {
        assert(request('POST', $url, array_replace($valid, $invalid) + ['csrf_token' => $_SESSION['csrf_token']])[0] === 422);
    }
    assert(count(app\models\Circuit::findAll()) === $count && app\models\Circuit::findById('1') === $original);
}
assert(request('POST', '/backoffice/circuits/create', ['csrf_token' => $_SESSION['csrf_token']])[0] === 422);
$duplicate = array_replace($valid, ['label' => $original['label']]);
$response = request('POST', '/backoffice/circuits/create', $duplicate + ['csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 422 && strpos($response[2], 'Un circuit porte déjà ce libellé.') !== false);
assert(count(app\models\Circuit::findAll()) === $count);

$response = request('POST', '/backoffice/circuits/create', array_replace($valid, ['label' => '  ' . $valid['label'] . '  ']) + ['csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 303 && $response[1]['Location'] === '/backoffice/circuits');
$newId = (string) $db->lastInsertId();
assert(count(app\models\Circuit::findAll()) === $count + 1);
assert(app\models\Circuit::findById($newId) === ['id' => (int) $newId, 'label' => $valid['label'], 'duree_estimee_minutes' => 360, 'prix_ar' => 0]);
$body = request('GET', '/backoffice/circuits/' . $newId . '/edit')[2];
assert(strpos($body, 'value="Tana → Fianarantsoa"') !== false && strpos($body, 'value="360"') !== false);
assert(strpos($body, 'action="/backoffice/circuits/' . $newId . '/edit"') !== false);
$response = request('POST', '/backoffice/circuits/1/edit', $valid + ['csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 422 && app\models\Circuit::findById('1') === $original);

$edited = ['label' => '<script>alert(1)</script>', 'duree_estimee_minutes' => '1', 'prix_ar' => '25000'];
foreach ([1, 2] as $attempt) {
    $response = request('POST', '/backoffice/circuits/1/edit', $edited + ['csrf_token' => $_SESSION['csrf_token']]);
    assert($response[0] === 303 && $response[1]['Location'] === '/backoffice/circuits');
}
assert(app\models\Circuit::findById('1') === ['id' => 1, 'label' => $edited['label'], 'duree_estimee_minutes' => 1, 'prix_ar' => 25000]);
foreach (['/backoffice/circuits', '/backoffice/circuits/1/edit'] as $url) {
    $body = request('GET', $url)[2];
    assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false && strpos($body, '<script>') === false);
}
assert($db->query('SELECT * FROM circuit_vehicule WHERE id_circuit = 1')->fetchAll(PDO::FETCH_ASSOC) === $assignments);
assert($db->query($reservationQuery)->fetchAll(PDO::FETCH_ASSOC) === $reservations);
assert($db->query('PRAGMA foreign_key_check')->fetchAll() === []);
assert(request('GET', '/backoffice/circuits/999/edit')[0] === 404);
assert(request('POST', '/backoffice/circuits/999/edit', $valid + ['csrf_token' => $_SESSION['csrf_token']])[0] === 404);
assert(request('GET', '/backoffice/circuits/not-a-number/edit')[0] === 404);
$body = Flight::view()->fetch('circuits/index', ['circuits' => []]);
assert(strpos($body, 'Aucun circuit pour le moment.') !== false && strpos($body, '<table>') === false);
echo "Circuit creation, listing, editing, validation and access tests passed.\n";
