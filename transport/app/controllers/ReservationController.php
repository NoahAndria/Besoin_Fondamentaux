<?php

namespace app\controllers;

use app\repositories\DepartRepository;
use Flight;

class ReservationController
{
    public static function index(): void
    {
        if (!self::authorize()) {
            return;
        }
        $departs = new DepartRepository(Flight::db());
        Flight::render('reservations/index', ['reservations' => $departs->findAllReservations()]);
    }

    public static function cancel(string $id): void
    {
        if (!self::authorize()) {
            return;
        }
        if (!AuthController::hasValidToken()) {
            Flight::halt(403, 'Jeton de formulaire invalide. Rechargez la page.');
            return;
        }
        $departs = new DepartRepository(Flight::db());
        if (!$departs->cancelReservation($id)) {
            Flight::halt(404, 'Réservation introuvable.');
            return;
        }
        Flight::redirect('/backoffice/reservations');
    }

    private static function authorize(): bool
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (!isset($_SESSION['user'])) {
            Flight::redirect('/backoffice/login');
            return false;
        }
        return true;
    }
}
