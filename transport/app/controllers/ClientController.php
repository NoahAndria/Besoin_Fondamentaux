<?php

namespace app\controllers;

use app\repositories\ClientRepository;
use Flight;
use PDOException;

class ClientController
{
    public static function index(): void
    {
        if (!self::authorize()) {
            return;
        }
        $clients = new ClientRepository(Flight::db());
        Flight::render('clients/index', ['clients' => $clients->findAll()]);
    }

    public static function edit(string $id): void
    {
        $writing = Flight::request()->method === 'POST';
        if (!self::authorize($writing)) {
            return;
        }
        $clients = new ClientRepository(Flight::db());
        $client = $clients->findById($id);
        if ($client === null) {
            Flight::halt(404, 'Client introuvable.');
            return;
        }
        $error = '';
        if ($writing) {
            foreach (['nom', 'tel'] as $field) {
                $value = Flight::request()->data[$field];
                $client[$field] = is_string($value) ? trim($value) : '';
            }
            if (preg_match('/\A[^\x00-\x1F\x7F]{1,200}\z/u', $client['nom']) !== 1
                || strlen($client['tel']) > 30 || preg_match('/\A\+?[0-9][0-9 ()-]*\z/', $client['tel']) !== 1) {
                $error = 'Saisissez un nom de 1 à 200 caractères et un numéro de téléphone de 30 caractères maximum (chiffres, espaces, parenthèses, tirets et préfixe +).';
            } else {
                try {
                    if (!$clients->update($id, $client['nom'], $client['tel'])) {
                        Flight::halt(404, 'Client introuvable.');
                        return;
                    }
                    Flight::redirect('/backoffice/clients');
                    return;
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000' || strpos($exception->getMessage(), 'UNIQUE constraint failed: client.tel') === false) {
                        throw $exception;
                    }
                    $error = 'Ce numéro de téléphone est déjà utilisé par un autre client.';
                }
            }
            Flight::response()->status(422);
        }
        Flight::render('clients/edit', ['client' => $client, 'error' => $error]);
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
