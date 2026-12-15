<?php

// Runs from smoke.php against its isolated, seeded database.
$savedSession = $_SESSION;
$routes = [['GET', '/backoffice/clients'], ['GET', '/backoffice/clients/1/edit'], ['POST', '/backoffice/clients/1/edit']];
foreach ([[], ['client' => ['id' => 1]]] as $session) {
    $_SESSION = $session;
    foreach ($routes as [$method, $url]) {
        assert(request($method, $url)[1]['Location'] === '/backoffice/login');
    }
}
foreach ([$savedSession, $adminSession] as $session) {
    $_SESSION = $session;
    [$status, $headers, $body] = request('GET', '/backoffice/clients');
    assert($status === 200 && $headers['Cache-Control'] === 'no-store');
    assert(strpos($body, 'href="/backoffice/clients"') !== false);
    assert(strpos($body, 'Client Démo A') !== false && strpos($body, '0300000001') !== false);
    assert(strpos($body, 'href="/backoffice/clients/1/edit"') !== false);
    assert(strpos($body, 'mdp_hash') === false && strpos($body, '$2y$') === false);
    [$status, , $body] = request('GET', '/backoffice/clients/1/edit');
    assert($status === 200 && strpos($body, 'value="Client Démo A"') !== false);
    assert(strpos($body, 'value="0300000001"') !== false && strpos($body, 'action="/backoffice/clients/1/edit"') !== false);
    assert(strpos($body, 'mdp_hash') === false && strpos($body, '$2y$') === false);
}
$_SESSION = $savedSession;
$original = app\models\Client::findById('1');
$secondClient = app\models\Client::findById('2');
$hash = $db->query('SELECT mdp_hash FROM client WHERE id = 1')->fetchColumn();
$reservations = $db->query('SELECT * FROM reservation WHERE id_reserveur = 1')->fetchAll(PDO::FETCH_ASSOC);
assert(!array_key_exists('mdp_hash', app\models\Client::findAll()[0]));
$valid = ['nom' => 'Nouveau nom', 'tel' => '0310000001'];
assert(request('POST', '/backoffice/clients/1/edit', $valid)[0] === 403);
assert(request('POST', '/backoffice/clients/1/edit', $valid + ['csrf_token' => 'bad'])[0] === 403);
foreach ([['nom' => '   '], ['nom' => ['bad']], ['nom' => str_repeat('a', 201)],
    ['nom' => "bad\nname"], ['nom' => "bad\xFFname"], ['tel' => ''], ['tel' => ['bad']],
    ['tel' => null], ['tel' => 'not-a-phone'], ['tel' => str_repeat('0', 31)], ['tel' => "0300\n000001"]] as $invalid) {
    assert(request('POST', '/backoffice/clients/1/edit', array_replace($valid, $invalid) + ['csrf_token' => $_SESSION['csrf_token']])[0] === 422);
    assert(app\models\Client::findById('1') === $original);
}
assert(request('POST', '/backoffice/clients/1/edit', ['csrf_token' => $_SESSION['csrf_token']])[0] === 422);
$response = request('POST', '/backoffice/clients/1/edit', array_replace($valid, ['tel' => $secondClient['tel']]) + ['csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 422 && strpos($response[2], 'Ce numéro de téléphone est déjà utilisé') !== false);
assert(app\models\Client::findById('1') === $original && app\models\Client::findById('2') === $secondClient);
$body = request('POST', '/backoffice/clients/1/edit', array_replace($valid, ['tel' => '<script>alert(1)</script>']) + ['csrf_token' => $_SESSION['csrf_token']])[2];
assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false && strpos($body, '<script>') === false);

$edited = ['nom' => '<script>alert(2)</script>', 'tel' => '0310000001'];
foreach ([1, 2] as $attempt) {
    $response = request('POST', '/backoffice/clients/1/edit', ['nom' => '  ' . $edited['nom'] . '  ', 'tel' => ' ' . $edited['tel'] . ' ',
        'mdp_hash' => 'must-not-replace-hash', 'id' => '2', 'csrf_token' => $_SESSION['csrf_token']]);
    assert($response[0] === 303 && $response[1]['Location'] === '/backoffice/clients');
}
assert(app\models\Client::findById('1') === array_replace($original, $edited));
assert(app\models\Client::findById('2') === $secondClient && count(app\models\Client::findAll()) === 3);
assert($db->query('SELECT mdp_hash FROM client WHERE id = 1')->fetchColumn() === $hash);
assert($db->query('SELECT * FROM reservation WHERE id_reserveur = 1')->fetchAll(PDO::FETCH_ASSOC) === $reservations);
foreach (['/backoffice/clients', '/backoffice/clients/1/edit'] as $url) {
    $body = request('GET', $url)[2];
    assert(strpos($body, '&lt;script&gt;alert(2)&lt;/script&gt;') !== false && strpos($body, '<script>') === false);
}
assert(request('GET', '/backoffice/clients/999/edit')[0] === 404);
assert(request('POST', '/backoffice/clients/999/edit', $valid + ['csrf_token' => $_SESSION['csrf_token']])[0] === 404);
assert(request('GET', '/backoffice/clients/not-a-number/edit')[0] === 404);
$body = Flight::view()->fetch('clients/index', ['clients' => []]);
assert(strpos($body, 'Aucun client pour le moment.') !== false && strpos($body, '<table>') === false);

request('POST', '/logout', ['csrf_token' => $_SESSION['csrf_token']]);
request('GET', '/login');
assert(request('POST', '/login', ['mail' => $original['mail'], 'password' => 'test', 'csrf_token' => $_SESSION['csrf_token']])[0] === 303);
assert($_SESSION['client'] === app\models\Client::findById('1'));
assert(request('GET', '/')[1]['Location'] === '/client/departs');
assert($_SESSION['client']['tel'] === $edited['tel'] && $_SESSION['client']['nom'] === $edited['nom']);
$_SESSION = $savedSession;
$formatted = '+261 34 12 345 67';
assert(request('POST', '/backoffice/clients/1/edit', array_replace($valid, ['tel' => $formatted]) + ['csrf_token' => $_SESSION['csrf_token']])[0] === 303);
assert((new app\services\ClientAuthService())->authenticate($original['mail'], 'test')['tel'] === $formatted);
$db->exec("INSERT INTO client (nom, tel, mdp_hash) VALUES ('Client antérieur', '0340001090', 'hash')");
$legacy = (string) $db->lastInsertId();
$legacyForm = ['nom' => 'Client antérieur', 'tel' => '0340001090', 'mail' => 'ancien@example.com'];
assert(request('POST', '/backoffice/clients/' . $legacy . '/edit', $legacyForm + ['csrf_token' => $_SESSION['csrf_token']])[0] === 303);
assert(app\models\Client::findById($legacy)['mail'] === null);
$_SESSION = $adminSession;
assert(request('POST', '/backoffice/clients/' . $legacy . '/edit', $legacyForm + ['csrf_token' => $_SESSION['csrf_token']])[0] === 303);
assert(app\models\Client::findById($legacy)['mail'] === 'ancien@example.com');
$db->prepare('DELETE FROM client WHERE id = ?')->execute([$legacy]);
$_SESSION = $savedSession;
assert($db->query('PRAGMA foreign_key_check')->fetchAll() === []);
echo "Backoffice client listing, editing, validation and login tests passed.\n";
