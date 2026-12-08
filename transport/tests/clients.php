<?php

// Runs from smoke.php against its isolated database.
assert(request('GET', '/')[1]['Location'] === '/login');
[$status, $headers, $body] = request('GET', '/login');
assert($status === 200 && strpos($body, '<h1>Client login</h1>') !== false);
assert($headers['Cache-Control'] === 'no-store');
assert(strpos($body, 'name="tel" type="tel"') !== false);
assert(strpos($body, 'action="/login"') !== false && strpos($body, 'value="test"') !== false);
assert(strpos($body, 'href="/backoffice/login"') !== false);
assert(request('POST', '/login', ['tel' => '0300000001', 'password' => 'test'])[0] === 403);

foreach ([['0300000001', 'wrong'], ['missing', 'test'], ['Client Démo A', 'test'],
    ["' OR 1=1 --", 'test'], [['bad'], 'test'], ['0300000001', ['bad']],
    [null, 'test'], ['0300000001', null], ['   ', 'test'], ['0300000001', '']] as [$tel, $password]) {
    $response = request('POST', '/login', ['tel' => $tel, 'password' => $password, 'csrf_token' => $_SESSION['csrf_token']]);
    assert($response[0] === 401 && strpos($response[2], 'Invalid telephone number or password.') !== false);
    assert(!isset($_SESSION['client']) && !isset($_SESSION['user']));
}
$body = request('POST', '/login', ['tel' => '<script>alert(1)</script>', 'password' => 'private-password', 'csrf_token' => $_SESSION['csrf_token']])[2];
assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false);
assert(strpos($body, '<script>') === false && strpos($body, 'private-password') === false);

foreach ($db->query('SELECT id, nom, tel FROM client ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $client) {
    $oldId = session_id();
    $oldToken = $_SESSION['csrf_token'];
    $response = request('POST', '/login', ['tel' => ' ' . $client['tel'] . ' ', 'password' => 'test', 'csrf_token' => $oldToken]);
    assert($response[0] === 303 && $response[1]['Location'] === '/');
    assert(session_id() !== $oldId && $_SESSION['csrf_token'] !== $oldToken);
    assert($_SESSION['client'] === $client && !isset($_SESSION['user']));
    assert(!isset($_SESSION['client']['mdp_hash']));
    assert(request('GET', '/login')[1]['Location'] === '/');
    [$status, $headers, $body] = request('GET', '/');
    assert($status === 200 && $headers['Cache-Control'] === 'no-store');
    assert(strpos($body, $client['nom']) !== false && strpos($body, $client['tel']) !== false);
    assert(strpos($body, 'action="/client/logout"') !== false && strpos($body, '$2y$') === false);
    foreach (['/tasks', '/admin/users', '/admin-page', '/user-page'] as $url) {
        assert(request('GET', $url)[1]['Location'] === '/backoffice/login');
    }
    assert(request('POST', '/admin/users/2/toggle-active', ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/backoffice/login');
    assert(request('GET', '/client/logout')[0] === 405);
    assert(request('POST', '/client/logout', ['csrf_token' => 'bad'])[0] === 403);
    assert(isset($_SESSION['client']));
    assert(request('POST', '/client/logout', ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/login');
    assert(!isset($_SESSION['client']));
    assert(request('GET', '/')[1]['Location'] === '/login');
}

request('POST', '/backoffice/login', ['email' => 'admin@example.com', 'password' => 'Admin123!', 'csrf_token' => $_SESSION['csrf_token']]);
assert(isset($_SESSION['user']));
request('POST', '/login', ['tel' => '0300000001', 'password' => 'test', 'csrf_token' => $_SESSION['csrf_token']]);
assert(isset($_SESSION['client']) && !isset($_SESSION['user']));
request('POST', '/backoffice/login', ['email' => 'admin@example.com', 'password' => 'Admin123!', 'csrf_token' => $_SESSION['csrf_token']]);
assert(isset($_SESSION['user']) && !isset($_SESSION['client']));
request('POST', '/logout', ['csrf_token' => $_SESSION['csrf_token']]);
request('GET', '/login');

$statement = $db->prepare('INSERT INTO client (nom, tel, mdp_hash) VALUES (?, ?, ?)');
$statement->execute(['<script>alert(2)</script>', '0399999999', password_hash('actual-password', PASSWORD_DEFAULT)]);
assert(request('POST', '/login', ['tel' => '0399999999', 'password' => 'test', 'csrf_token' => $_SESSION['csrf_token']])[0] === 401);
assert(request('POST', '/login', ['tel' => '0399999999', 'password' => 'actual-password', 'csrf_token' => $_SESSION['csrf_token']])[0] === 303);
$body = request('GET', '/')[2];
assert(strpos($body, '&lt;script&gt;alert(2)&lt;/script&gt;') !== false && strpos($body, '<script>') === false);
$db->exec("DELETE FROM client WHERE tel = '0399999999'");
assert(request('GET', '/')[1]['Location'] === '/login');
assert(!isset($_SESSION['client']));
