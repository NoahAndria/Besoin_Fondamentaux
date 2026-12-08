<?php

namespace app\controllers;

use app\repositories\CircuitRepository;
use Flight;
use PDOException;

class CircuitController
{
    public static function index(): void
    {
        if (!self::authorize()) {
            return;
        }
        $circuits = new CircuitRepository(Flight::db());
        Flight::render('circuits/index', ['circuits' => $circuits->findAll()]);
    }

    public static function create(): void
    {
        self::form();
    }

    public static function edit(string $id): void
    {
        self::form($id);
    }

    private static function form(?string $id = null): void
    {
        $writing = Flight::request()->method === 'POST';
        if (!self::authorize($writing)) {
            return;
        }
        $circuits = new CircuitRepository(Flight::db());
        $circuit = $id === null ? ['label' => '', 'duree_estimee_minutes' => '', 'prix_ar' => ''] : $circuits->findById($id);
        if ($circuit === null) {
            Flight::halt(404, 'Circuit introuvable.');
            return;
        }
        $error = '';
        if ($writing) {
            foreach (['label', 'duree_estimee_minutes', 'prix_ar'] as $field) {
                $value = Flight::request()->data[$field];
                $circuit[$field] = is_string($value) ? trim($value) : '';
            }
            $duration = filter_var($circuit['duree_estimee_minutes'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $price = filter_var($circuit['prix_ar'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if (preg_match('/\A[^\x00-\x1F\x7F]{1,200}\z/u', $circuit['label']) !== 1 || $duration === false || $price === false) {
                $error = 'Saisissez un libellé de 1 à 200 caractères, une durée entière positive et un prix entier positif ou nul.';
            } else {
                try {
                    if ($id === null) {
                        $circuits->create($circuit['label'], $duration, $price);
                    } elseif (!$circuits->update($id, $circuit['label'], $duration, $price)) {
                        Flight::halt(404, 'Circuit introuvable.');
                        return;
                    }
                    Flight::redirect('/backoffice/circuits');
                    return;
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000' || strpos($exception->getMessage(), 'UNIQUE constraint failed: circuit.label') === false) {
                        throw $exception;
                    }
                    $error = 'Un circuit porte déjà ce libellé.';
                }
            }
            Flight::response()->status(422);
        }
        Flight::render('circuits/form', ['id' => $id, 'circuit' => $circuit, 'error' => $error]);
    }

    private static function authorize(bool $writing = false): bool
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (!isset($_SESSION['user'])) {
            Flight::redirect('/backoffice/login');
            return false;
        }
        if ($writing && !AuthController::hasValidToken()) {
            Flight::halt(403, 'Jeton de formulaire invalide. Rechargez la page.');
            return false;
        }
        return true;
    }
}
