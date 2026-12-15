<?php

use app\api\Reponse;
use app\api\v1\ReservationControllerV1;

Flight::map('notFound', function () {
    $path = parse_url(Flight::request()->url, PHP_URL_PATH);
    if ($path === '/api' || str_starts_with($path, '/api/')) {
        Reponse::erreur('Route introuvable', 404);
    } else {
        Flight::app()->_notFound();
    }
});

Flight::group('/api/v1', function () {
    Flight::route('GET /reservations',      [ReservationControllerV1::class, 'lister']);
    Flight::route('GET /reservations/@id',  [ReservationControllerV1::class, 'lire']);
});
