<?php

// Runs from smoke.php against a fresh, isolated database.
$savedSession = $_SESSION;
$db = new flight\database\SimplePdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../sql/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../sql/seed.sql'));
foreach ([[], ['client' => ['id' => 1]]] as $session) {
    $_SESSION = $session;
    assert(request('GET', '/backoffice/dashboard')[1]['Location'] === '/backoffice/login');
}
$_SESSION = $savedSession;
assert($_SESSION['user']['role'] === 'USER');
assert(request('GET', '/backoffice/dashboard')[0] === 403);
assert(strpos(request('GET', '/user-page')[2], 'href="/backoffice/dashboard"') === false);
$_SESSION = $adminSession;
assert(strpos(request('GET', '/admin-page')[2], 'href="/backoffice/dashboard"') !== false);
$stats = app\models\Reservation::dashboardStats();
assert($stats['total_reservations'] === 3 && $stats['reservations_du_jour'] === 3 && $stats['chiffre_affaires'] === 155000);
$today = $db->query("SELECT date('now', '+3 hours')")->fetchColumn();
assert($stats['jour'] === $today);
$db->exec("DELETE FROM reservation;
    INSERT INTO reservation (id, id_reserveur, id_depart, nombre_places, statut, dateReservation) VALUES
    (1, 1, 1, 2, 'envoye', date('now', '+3 hours') || ' 00:00:00'),
    (2, 2, 3, 3, 'envoye', date('now', '+3 hours', '-1 day') || ' 23:59:59'),
    (3, 3, 1, 4, 'annule', date('now', '+3 hours') || ' 23:59:59'),
    (4, 1, 3, 1, 'envoye', date('now', '+3 hours', '+1 day') || ' 00:00:00');");
assert(app\models\Reservation::dashboardStats() === ['total_reservations' => 4, 'reservations_du_jour' => 2, 'chiffre_affaires' => 290000, 'jour' => $today]);
[$status, $headers, $body] = request('GET', '/backoffice/dashboard');
assert($status === 200 && $headers['Cache-Control'] === 'no-store');
assert(strpos($body, '<h1>Dashboard</h1>') !== false);
assert(strpos($body, '<dd>4</dd>') !== false && strpos($body, '<dd>2</dd>') !== false);
assert(strpos($body, '<dd>290 000 Ar</dd>') !== false);
assert(strpos($body, 'heure de Madagascar') !== false && strpos($body, 'tarif actuel du circuit') !== false);
assert(request('POST', '/backoffice/reservations/1/annuler', ['csrf_token' => $_SESSION['csrf_token']])[0] === 303);
assert(app\models\Reservation::dashboardStats() === ['total_reservations' => 4, 'reservations_du_jour' => 2, 'chiffre_affaires' => 180000, 'jour' => $today]);
$db->exec("UPDATE reservation SET statut = 'annule'");
assert(app\models\Reservation::dashboardStats()['chiffre_affaires'] === 0);
$db->exec('DELETE FROM reservation');
assert(app\models\Reservation::dashboardStats() === ['total_reservations' => 0, 'reservations_du_jour' => 0, 'chiffre_affaires' => 0, 'jour' => $today]);
[$status, , $body] = request('GET', '/backoffice/dashboard');
assert($status === 200 && substr_count($body, '<dd>0</dd>') === 2 && strpos($body, '<dd>0 Ar</dd>') !== false);
$_SESSION = $savedSession;
