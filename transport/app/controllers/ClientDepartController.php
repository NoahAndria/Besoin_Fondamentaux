<?php

namespace app\controllers;

use app\repositories\DepartRepository;
use Flight;

class ClientDepartController
{
    public static function index(): void
    {
        if (!self::authorize()) {
            return;
        }
        $departs = new DepartRepository(Flight::db());
        Flight::render('client/departs', ['departs' => $departs->findUpcoming()]);
    }

    public static function show(string $id): void
    {
        if (self::authorize()) {
            $places = self::parsePlaces(Flight::request()->query->places);
            self::showDepart(new DepartRepository(Flight::db()), $id, '', 200, $places);
        }
    }

    public static function reserve(string $id): void
    {
        if (!self::authorize()) {
            return;
        }
        if (!AuthController::hasValidToken()) {
            Flight::halt(403, 'Jeton de formulaire invalide. Rechargez la page.');
            return;
        }
        $departs = new DepartRepository(Flight::db());
        $places = self::parsePlaces(Flight::request()->data->places);
        $token = Flight::request()->data->confirmation_token;
        if ($places === null || !is_string($token) || preg_match('/\A[a-f0-9]{32}\z/', $token) !== 1) {
            self::showDepart($departs, $id, 'Indiquez un nombre de places valide.', 422);
            return;
        }
        if ($departs->reserve($id, (int) $_SESSION['client']['id'], $places, $token)) {
            $_SESSION['reservation_confirmee'] = true;
            Flight::redirect('/client/reservations');
            return;
        }
        self::showDepart($departs, $id, 'La réservation est indisponible pour ce nombre de places. Vérifiez la disponibilité du départ.', 409);
    }

    public static function reservations(): void
    {
        if (!self::authorize()) {
            return;
        }
        $departs = new DepartRepository(Flight::db());
        $confirmed = $_SESSION['reservation_confirmee'] ?? false;
        unset($_SESSION['reservation_confirmee']);
        Flight::render('client/reservations', [
            'reservations' => $departs->reservationsForClient((int) $_SESSION['client']['id']),
            'confirmed' => $confirmed,
        ]);
    }

    private static function showDepart(DepartRepository $departs, string $id, string $error = '', int $status = 200, ?int $previewPlaces = null): void
    {
        $depart = $departs->findById($id);
        if ($depart === null) {
            Flight::halt(404, 'Départ introuvable.');
            return;
        }
        Flight::response()->status($status);
        Flight::render('client/depart', ['depart' => $depart, 'error' => $error, 'previewPlaces' => $previewPlaces]);
    }

    private static function parsePlaces($value): ?int
    {
        if (!is_string($value)) {
            return null;
        }
        $places = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $places === false ? null : $places;
    }

    private static function authorize(): bool
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (!isset($_SESSION['client'])) {
            Flight::redirect('/login');
            return false;
        }
        return true;
    }
}
