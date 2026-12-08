<?php

// Vérifie les routes du parcours client sur la base SQLite isolée.
foreach (['/client/departs', '/client/departs/1', '/client/reservations'] as $url) {
    assert(request('GET', $url)[1]['Location'] === '/login');
}
assert(request('POST', '/client/departs/1/reserver')[1]['Location'] === '/login');
$_SESSION['user'] = ['id' => 1, 'role' => 'ADMIN'];
assert(request('GET', '/client/departs')[1]['Location'] === '/login');

$_SESSION = ['client' => ['id' => 1]];
[$status, , $body] = request('GET', '/client/departs');
assert($status === 200 && strpos($body, 'href="/client/departs/1"') !== false);
assert(strpos($body, 'href="/client/departs/5"') === false);
assert(request('GET', '/client/departs/999')[0] === 404);
$postUrl = '/client/departs/1/reserver';
$balance = 'SELECT SUM(nombre_places) FROM reservation WHERE id_depart = 1';
assert((int) $db->query($balance)->fetchColumn() === 2);
[$status, , $body] = request('GET', '/client/departs/1?places=12');
assert($status === 200 && strpos($body, 'Confirmer la réservation') !== false);
assert((int) $db->query($balance)->fetchColumn() === 2);
assert(preg_match('/name="confirmation_token" value="([a-f0-9]{32})"/', $body, $token) === 1);
$form = ['places' => '12', 'confirmation_token' => $token[1], 'csrf_token' => $_SESSION['csrf_token']];
[$status, , $body] = request('POST', $postUrl, array_replace($form, ['places' => '0']));
assert($status === 422 && strpos($body, 'id="places-error"') !== false);
[$status, , $body] = request('POST', $postUrl, array_replace($form, ['places' => '13']));
assert($status === 409 && strpos($body, 'id="places-error"') !== false && strpos($body, 'value="13"') !== false);
assert(request('POST', $postUrl, array_replace($form, ['csrf_token' => 'bad']))[0] === 403);
assert(request('POST', '/client/departs/5/reserver', $form)[0] === 409);
assert(request('POST', $postUrl, $form)[1]['Location'] === '/client/reservations');
assert(request('POST', $postUrl, $form)[1]['Location'] === '/client/reservations');
assert(request('POST', $postUrl, array_replace($form, ['places' => '1', 'confirmation_token' => str_repeat('a', 32)]))[0] === 409);
assert((int) $db->query($balance)->fetchColumn() === 14);
$body = request('GET', '/client/reservations')[2];
assert(strpos($body, 'Votre réservation est confirmée.') !== false && strpos($body, '12 places') !== false);
assert(strpos($body, 'Réservation n° 2') === false);
assert(strpos(request('GET', '/client/departs/1')[2], 'Complet') !== false);

$db->exec("INSERT INTO circuit_vehicule (id, id_vehicule, id_circuit, depart)
           VALUES (6, 1, 1, datetime('now', '+3 hours', '-1 day'))");
assert(strpos(request('GET', '/client/departs')[2], 'href="/client/departs/6"') === false);
assert(request('POST', '/client/departs/6/reserver', $form)[0] === 409);
assert(strpos(request('GET', '/client/departs/6')[2], 'Départ passé') !== false);

$db->exec('DELETE FROM reservation WHERE confirmation_token IS NOT NULL; DELETE FROM circuit_vehicule WHERE id = 6;');
$_SESSION = [];
