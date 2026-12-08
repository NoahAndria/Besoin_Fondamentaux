<?php

namespace app\controllers;

use app\repositories\VehiculeRepository;
use Flight;
use PDOException;

class VehiculeController
{
    public static function index(): void
    {
        if (!self::authorize()) {
            return;
        }
        $vehicules = new VehiculeRepository(Flight::db());
        Flight::render('vehicules/index', ['vehicules' => $vehicules->findAll()]);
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
        $vehicules = new VehiculeRepository(Flight::db());
        $vehicule = $id === null
            ? ['immatriculation' => '', 'id_marque' => '', 'id_categorie' => '', 'wifi' => '0', 'disponible' => '1']
            : $vehicules->findById($id);
        if ($vehicule === null) {
            Flight::halt(404, 'Véhicule introuvable.');
            return;
        }
        $marques = $vehicules->findMarques();
        $categories = $vehicules->findCategories();
        $error = '';
        if ($writing) {
            foreach (['immatriculation', 'id_marque', 'id_categorie', 'wifi', 'disponible'] as $field) {
                $value = Flight::request()->data[$field];
                $vehicule[$field] = is_string($value) ? trim($value) : '';
            }
            $marque = filter_var($vehicule['id_marque'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $category = filter_var($vehicule['id_categorie'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (preg_match('/\A[^\x00-\x1F\x7F]{1,200}\z/u', $vehicule['immatriculation']) !== 1
                || !in_array($marque, array_column($marques, 'id'), true)
                || !in_array($category, array_column($categories, 'id'), true)
                || !in_array($vehicule['wifi'], ['0', '1'], true)
                || !in_array($vehicule['disponible'], ['0', '1'], true)) {
                $error = 'Saisissez une immatriculation de 1 à 200 caractères, une marque et une catégorie existantes, puis choisissez Oui ou Non pour le Wi-Fi et la disponibilité.';
            } else {
                try {
                    if ($id === null) {
                        $vehicules->create($vehicule['immatriculation'], $marque, $category, $vehicule['wifi'], $vehicule['disponible']);
                    } elseif (!$vehicules->update($id, $vehicule['immatriculation'], $marque, $category, $vehicule['wifi'], $vehicule['disponible'])) {
                        Flight::halt(404, 'Véhicule introuvable.');
                        return;
                    }
                    Flight::redirect('/backoffice/vehicules');
                    return;
                } catch (PDOException $exception) {
                    if ($exception->getCode() === '23000' && strpos($exception->getMessage(), 'UNIQUE constraint failed: vehicule.immatriculation') !== false) {
                        $error = 'Un véhicule porte déjà cette immatriculation.';
                    } elseif ($exception->getCode() === '23000' && strpos($exception->getMessage(), 'FOREIGN KEY constraint failed') !== false) {
                        $error = 'La marque ou la catégorie n’existe plus. Rechargez la page.';
                    } else {
                        throw $exception;
                    }
                }
            }
            Flight::response()->status(422);
        }
        Flight::render('vehicules/form', ['id' => $id, 'vehicule' => $vehicule, 'marques' => $marques, 'categories' => $categories, 'error' => $error]);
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
