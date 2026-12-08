<?php

namespace app\controllers;

use app\repositories\DepartRepository;
use app\repositories\CircuitRepository;
use app\repositories\VehiculeRepository;
use Flight;

class ClientDepartController
{
    public static function index(): void
    {
        if (!self::authorize()) {
            return;
        }
        $filters = ['categorie' => '', 'circuit' => '', 'recherche' => '', 'tri' => 'date'];
        foreach ($filters as $field => $default) {
            $value = Flight::request()->query[$field] ?? $default;
            if (!is_string($value)) {
                Flight::halt(400, 'Paramètres de recherche invalides.');
                return;
            }
            $filters[$field] = trim($value);
        }
        foreach (['categorie', 'circuit'] as $field) {
            if ($filters[$field] !== '' && filter_var($filters[$field], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
                Flight::halt(400, 'Filtre de catégorie ou de circuit invalide.');
                return;
            }
        }
        if (!isset(DepartRepository::SORTS[$filters['tri']]) || preg_match('/\A[^\x00-\x1F\x7F]{0,200}\z/u', $filters['recherche']) !== 1) {
            Flight::halt(400, 'Paramètres de recherche ou de tri invalides.');
            return;
        }
        $departs = new DepartRepository(Flight::db());
        Flight::render('client/departs', [
            'departs' => $departs->findUpcoming($filters),
            'filters' => $filters,
            'categories' => (new VehiculeRepository(Flight::db()))->findCategories(),
            'circuits' => (new CircuitRepository(Flight::db()))->findAll(),
        ]);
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
