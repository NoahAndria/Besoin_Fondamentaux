<?php

$savedSession = $_SESSION;
$archiveUrl = '/backoffice/suppressions';
$departures = new app\repositories\DepartRepository($db);
$reservations = $db->query('SELECT * FROM reservation ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
foreach ([
    ['circuits', 'circuit', 'Tana → Majunga'],
    ['vehicules', 'vehicule', 'BUS-DEMO-01'],
] as [$type, $table, $label]) {
    $index = '/backoffice/' . $type;
    $delete = $index . '/1/supprimer';
    $restore = $archiveUrl . '/' . $type . '/1/restaurer';
    $rowQuery = 'SELECT * FROM ' . $table . ' WHERE id = 1';
    $original = $db->query($rowQuery)->fetch(PDO::FETCH_ASSOC);
    $_SESSION = ['client' => ['id' => 2]];
    assert(request('GET', $archiveUrl)[1]['Location'] === '/backoffice/login');
    assert(request('POST', $delete)[1]['Location'] === '/backoffice/login');
    assert(request('POST', $restore)[1]['Location'] === '/backoffice/login');

    $_SESSION = $savedSession;
    $form = ['csrf_token' => $_SESSION['csrf_token']];
    assert(request('GET', $delete)[0] === 405);
    assert(request('POST', $delete, ['confirm' => '1'])[0] === 403);
    assert(request('POST', $delete, $form)[0] === 422);
    assert(request('POST', $delete, $form + ['confirm' => '1'])[1]['Location'] === $index);
    $archived = $db->query($rowQuery)->fetch(PDO::FETCH_ASSOC);
    assert($archived['deleted_at'] !== null && $archived === array_replace($original, ['deleted_at' => $archived['deleted_at']]));
    assert(strpos(request('GET', $index)[2], $delete) === false);
    assert(request('GET', $index . '/1/edit')[0] === 404);
    $body = request('GET', $archiveUrl)[2];
    assert(strpos($body, $label) !== false && strpos($body, $restore) !== false);

    $_SESSION = ['client' => ['id' => 2]];
    assert(!isset(array_column($departures->findUpcoming(), null, 'id')[1]));
    assert(strpos(request('GET', '/client/reservations')[2], 'Réservation n° 2') !== false);
    assert(strpos(request('GET', '/client/departs/1')[2], 'Réservation indisponible') !== false);
    assert(!$departures->reserve('1', 2, 1, str_repeat('c', 32)));
    assert($db->query('SELECT * FROM reservation ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) === $reservations);

    $_SESSION = $savedSession;
    assert(request('POST', $restore)[0] === 403);
    assert(request('POST', $archiveUrl . '/users/1/restaurer', $form)[0] === 404);
    assert(request('POST', $restore, $form)[1]['Location'] === $archiveUrl);
    assert($db->query($rowQuery)->fetch(PDO::FETCH_ASSOC) === $original);
    assert(isset(array_column($departures->findUpcoming(), null, 'id')[1]));
}
$_SESSION = $savedSession;
