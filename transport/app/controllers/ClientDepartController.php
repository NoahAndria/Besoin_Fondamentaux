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
            $quantity = Flight::request()->query->places;
            $places = self::parsePlaces($quantity);
            $errors = $quantity !== null && $places === null
                ? ['places' => 'Saisissez un nombre entier de places, égal ou supérieur à 1.']
                : [];
            self::showDepart(new DepartRepository(Flight::db()), $id, $errors, $errors ? 422 : 200, $places, true);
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
        if ($places === null) {
            self::showDepart($departs, $id, ['places' => 'Saisissez un nombre entier de places, égal ou supérieur à 1.'], 422);
            return;
        }
        if (!is_string($token) || preg_match('/\A[a-f0-9]{32}\z/', $token) !== 1) {
            self::showDepart($departs, $id, ['form' => 'La confirmation est invalide. Cliquez de nouveau sur Réserver.'], 422, $places);
            return;
        }
        if ($departs->reserve($id, (int) $_SESSION['client']['id'], $places, $token)) {
            $_SESSION['reservation_confirmee'] = true;
            Flight::redirect('/client/reservations');
            return;
        }
        self::showDepart($departs, $id, ['places' => 'Ce nombre de places n’est plus disponible pour ce départ.'], 409, $places);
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

    private static function showDepart(DepartRepository $departs, string $id, array $errors = [], int $status = 200, ?int $places = null, bool $preview = false): void
    {
        $depart = $departs->findById($id);
        if ($depart === null) {
            Flight::halt(404, 'Départ introuvable.');
            return;
        }
        $remaining = (int) $depart['places_restantes'];
        $canBook = $depart['a_venir'] && !$depart['archive'] && $depart['disponible'] && $remaining > 0;
        if ($preview && $places !== null && (!$canBook || $places > $remaining)) {
            $errors['places'] = 'Ce nombre de places est indisponible pour ce départ.';
            $status = 422;
        }
        if (!$canBook && isset($errors['places'])) {
            unset($errors['places']);
            $errors['form'] = 'Ce départ ne peut plus être réservé.';
        }
        Flight::response()->status($status);
        Flight::render('client/depart', [
            'depart' => $depart,
            'errors' => $errors,
            'canBook' => $canBook,
            'remaining' => $remaining,
            'places' => $places ?? 1,
            'showConfirmation' => $preview && $places !== null && !$errors,
        ]);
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
