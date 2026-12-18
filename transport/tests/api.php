<?php

// Runs from smoke.php against its isolated, seeded database.
$apiSavedSession = $_SESSION;
$_SESSION = [];

$db->exec("UPDATE reservation SET confirmation_token = 'private-api-test-token' WHERE id = 1");
foreach (['/api/v1/reservations' => app\models\Reservation::lister(),
    '/api/v1/reservations/1' => app\models\Reservation::trouver(1)] as $url => $expected) {
    if (isset($expected['id'])) {
        unset($expected['confirmation_token']);
    } else {
        foreach ($expected as &$row) {
            unset($row['confirmation_token']);
        }
        unset($row);
    }
    [$status, $headers, $body] = request('GET', $url);
    assert($status === 200 && $headers['Content-Type'] === 'application/json');
    assert(json_decode($body, true, 512, JSON_THROW_ON_ERROR) === $expected);
}

foreach (['999999', 'invalide', '0', '-1', '1.5', '999999999999999999999999999'] as $id) {
    [$status, $headers, $body] = request('GET', '/api/v1/reservations/' . $id);
    assert($status === 404 && $headers['Content-Type'] === 'application/json');
    assert(json_decode($body, true, 512, JSON_THROW_ON_ERROR) === ['error' => 'Réservation introuvable']);
}

foreach (['/api', '/api?test=1', '/api/', '/api/inconnue', '/api/v1/inconnue', '/api/v2/reservations'] as $url) {
    [$status, $headers, $body] = request('GET', $url);
    assert($status === 404 && $headers['Content-Type'] === 'application/json', $url);
    assert(json_decode($body, true, 512, JSON_THROW_ON_ERROR) === ['erreur' => 'Route introuvable']);
}

foreach (['/page-inconnue', '/apiculture'] as $url) {
    [$status, $headers, $body] = request('GET', $url);
    assert($status === 404 && ($headers['Content-Type'] ?? '') !== 'application/json');
    assert($body === '<h1>404 Not Found</h1><h3>The page you have requested could not be found.</h3>');
}

$db->exec('UPDATE reservation SET confirmation_token = NULL WHERE id = 1');
$_SESSION = $apiSavedSession;
echo "API reservation responses, JSON 404 and HTML fallback tests passed.\n";
