<?php

namespace app\api\v1;

use app\models\Reservation;
use Flight;

class ReservationControllerV1
{
    public static function lister(): void
    {
        $liste = Reservation::lister();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
        $reservation = Reservation::trouver($id);
        if ($reservation === null) {
            Flight::json(['error' => 'Réservation introuvable.'], 404);
            return;
        }

        Flight::json($reservation);
    }
}
