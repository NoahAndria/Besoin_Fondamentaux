<?php

// Runs from smoke.php against its isolated database.
[$status, , $body] = request('GET', '/');
assert($status === 200 && strpos($body, 'Le taxi-brousse <em>réinventé.</em>') !== false);
assert(strpos($body, 'href="/login">Réserver mon trajet') !== false && strpos($body, 'href="/inscription"') !== false);
[$status, $headers, $body] = request('GET', '/login');
assert($status === 200 && strpos($body, '<h1>Connexion client</h1>') !== false);
assert($headers['Cache-Control'] === 'no-store');
assert(strpos($body, 'name="mail" type="email"') !== false && strpos($body, 'name="tel"') === false);
assert(strpos($body, 'action="/login"') !== false && strpos($body, 'value="test"') === false);
assert(strpos($body, 'href="/backoffice/login"') !== false);
assert(strpos($body, 'href="/mot-de-passe-oublie"') !== false);
assert(request('POST', '/login', ['mail' => 'client1@example.com', 'password' => 'test'])[0] === 403);
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === 0);
assert(request('POST', '/login', ['tel' => '0300000001', 'password' => 'test', 'csrf_token' => $_SESSION['csrf_token']])[0] === 422);

foreach ([['client1@example.com', 'wrong'], ['unknown@example.com', 'test']] as [$mail, $password]) {
    $response = request('POST', '/login', ['mail' => $mail, 'password' => $password, 'csrf_token' => $_SESSION['csrf_token']]);
    assert($response[0] === 401 && strpos($response[2], 'id="password-error"') !== false);
    assert(strpos($response[2], 'Adresse e-mail ou mot de passe incorrect.') !== false);
    assert(!isset($_SESSION['client']) && !isset($_SESSION['user']));
}
foreach ([['missing', 'test', 'mail'], ['Client Démo A', 'test', 'mail'], ["' OR 1=1 --", 'test', 'mail'],
    [['bad'], 'test', 'mail'], ['client1@example.com', ['bad'], 'password'], [null, 'test', 'mail'],
    ['client1@example.com', null, 'password'], ['   ', 'test', 'mail'], ['client1@example.com', '', 'password']] as [$mail, $password, $field]) {
    $response = request('POST', '/login', ['mail' => $mail, 'password' => $password, 'csrf_token' => $_SESSION['csrf_token']]);
    assert($response[0] === 422 && strpos($response[2], 'id="' . $field . '-error"') !== false);
    assert(!isset($_SESSION['client']) && !isset($_SESSION['user']));
}
$body = request('POST', '/login', ['mail' => '<script>alert(1)</script>', 'password' => 'private-password', 'csrf_token' => $_SESSION['csrf_token']])[2];
assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false);
assert(strpos($body, '<script>') === false && strpos($body, 'private-password') === false);
$failedLogins = $db->query('SELECT * FROM AuditLog')->fetchAll(PDO::FETCH_ASSOC);
assert(count($failedLogins) === 13);
foreach ($failedLogins as $entry) {
    assert($entry['action_code'] === 'LOGIN_USER_FAILED' && $entry['cible_type'] === 'CLIENT');
    assert($entry['acteur_id'] === null && $entry['cible_id'] === null);
    assert($entry['id'] > 0 && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z\z/', $entry['date_action']) === 1);
}
$db->exec(file_get_contents(__DIR__ . '/../sql/Audit-log.sql'));
$db->exec(file_get_contents(__DIR__ . '/../sql/Audit-log.sql'));
assert($db->query('SELECT * FROM AuditLog')->fetchAll(PDO::FETCH_ASSOC) === $failedLogins);

foreach ($db->query('SELECT id, nom, tel, mail FROM client ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $client) {
    $oldId = session_id();
    $oldToken = $_SESSION['csrf_token'];
    $response = request('POST', '/login', ['mail' => ' ' . strtoupper($client['mail']) . ' ', 'password' => 'test', 'csrf_token' => $oldToken]);
    assert($response[0] === 303 && $response[1]['Location'] === '/client/departs');
    assert(session_id() !== $oldId && $_SESSION['csrf_token'] !== $oldToken);
    assert($_SESSION['client'] === $client && !isset($_SESSION['user']));
    assert(!isset($_SESSION['client']['mdp_hash']));
    assert(request('GET', '/login')[1]['Location'] === '/client/departs');
    assert(request('GET', '/')[1]['Location'] === '/client/departs');
    [$status, $headers, $body] = request('GET', '/client/departs');
    assert($status === 200 && $headers['Cache-Control'] === 'no-store');
    assert(strpos($body, 'action="/client/logout"') !== false && strpos($body, '$2y$') === false);
    foreach (['/tasks', '/admin/users', '/admin-page', '/user-page'] as $url) {
        assert(request('GET', $url)[1]['Location'] === '/backoffice/login');
    }
    assert(request('POST', '/admin/users/2/toggle-active', ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/backoffice/login');
    assert(request('GET', '/client/logout')[0] === 405);
    assert(request('POST', '/client/logout', ['csrf_token' => 'bad'])[0] === 403);
    assert(isset($_SESSION['client']));
    assert(request('POST', '/client/logout', ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/');
    assert(!isset($_SESSION['client']));
    assert(request('GET', '/')[0] === 200);
}

request('POST', '/backoffice/login', ['email' => 'admin@example.com', 'password' => 'Admin123!', 'csrf_token' => $_SESSION['csrf_token']]);
assert(isset($_SESSION['user']));
request('POST', '/login', ['mail' => 'client1@example.com', 'password' => 'test', 'csrf_token' => $_SESSION['csrf_token']]);
assert(isset($_SESSION['client']) && !isset($_SESSION['user']));
request('POST', '/backoffice/login', ['email' => 'admin@example.com', 'password' => 'Admin123!', 'csrf_token' => $_SESSION['csrf_token']]);
assert(isset($_SESSION['user']) && !isset($_SESSION['client']));
request('POST', '/logout', ['csrf_token' => $_SESSION['csrf_token']]);
request('GET', '/login');
assert($db->query('SELECT * FROM AuditLog')->fetchAll(PDO::FETCH_ASSOC) === $failedLogins);

assert(request('GET', '/inscription')[0] === 200);
$registration = ['name' => ' Jao Test ', 'tel' => '+261 39 99 999 99', 'mail' => 'Jao@example.com', 'password' => 'actual-password'];
assert(request('POST', '/inscription', $registration)[0] === 403);
$registration['csrf_token'] = $_SESSION['csrf_token'];
[$status, , $body] = request('POST', '/inscription', array_replace($registration, ['name' => '', 'tel' => 'bad', 'mail' => 'bad', 'password' => 'short']));
assert($status === 422 && strpos($body, 'id="name-error"') !== false && strpos($body, 'id="tel-error"') !== false && strpos($body, 'id="mail-error"') !== false && strpos($body, 'id="password-error"') !== false);
assert(request('POST', '/inscription', array_replace($registration, ['password' => 'short']))[0] === 422);
assert(request('POST', '/inscription', array_replace($registration, ['tel' => 'bad']))[0] === 422);
$response = request('POST', '/inscription', $registration);
assert($response[0] === 303 && $response[1]['Location'] === '/client/departs');
assert($_SESSION['client']['nom'] === 'Jao Test' && $_SESSION['client']['tel'] === '0399999999');
assert($_SESSION['client']['mail'] === 'jao@example.com');
$passwordHash = $db->query("SELECT mdp_hash FROM client WHERE tel = '0399999999'")->fetchColumn();
assert(password_verify('actual-password', $passwordHash) && !isset($_SESSION['client']['mdp_hash']));
request('POST', '/client/logout', ['csrf_token' => $_SESSION['csrf_token']]);
request('GET', '/inscription');
$registration['csrf_token'] = $_SESSION['csrf_token'];
[$status, , $body] = request('POST', '/inscription', $registration);
assert($status === 422 && strpos($body, 'id="mail-error"') !== false && strpos($body, 'id="tel-error"') !== false);
assert(request('POST', '/login', ['mail' => 'jao@example.com', 'password' => 'actual-password', 'csrf_token' => $_SESSION['csrf_token']])[0] === 303);
$db->exec("DELETE FROM client WHERE tel = '0399999999'");
assert(request('GET', '/client/departs')[1]['Location'] === '/login');
assert(!isset($_SESSION['client']));
