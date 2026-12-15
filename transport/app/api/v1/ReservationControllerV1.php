<?php

namespace app\api\v1;

use app\api\Reponse;
use app\models\Reservation;

class ReservationControllerV1
{
    public static function lister(): void
    {
        Reponse::ok(Reservation::lister());
    }

    public static function lire(string $id): void
    {
        $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $reservation = $id === false ? null : Reservation::trouver($id);
        if ($reservation === null) {
            Reponse::erreur('Réservation introuvable.', 404);
            return;
        }

        Reponse::ok($reservation);
    }
}
