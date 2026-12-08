<?php

namespace app\controllers;

use app\repositories\ClientRepository;
use app\services\ClientAuthService;
use app\services\ClientValidation;
use Flight;

class ClientAuthController
{
    public static function showLogin(): void
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (isset($_SESSION['client'])) {
            Flight::redirect('/client/departs');
            return;
        }
        Flight::render('auth/client-login', ['tel' => '', 'errors' => []]);
    }

    public static function login(): void
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (!AuthController::hasValidToken()) {
            Flight::halt(403, 'Jeton de formulaire invalide. Rechargez la page.');
            return;
        }

        $tel = ClientValidation::text(Flight::request()->data->tel);
        $password = Flight::request()->data->password;
        $errors = array_filter([
            'tel' => $tel === '' ? 'Saisissez votre numéro de téléphone.' : ClientValidation::phoneFormatError($tel),
            'password' => !is_string($password) || $password === '' ? 'Saisissez votre mot de passe.' : null,
        ]);
        if ($errors) {
            Flight::response()->status(422);
            Flight::render('auth/client-login', ['tel' => $tel, 'errors' => $errors]);
            return;
        }
        $auth = new ClientAuthService(new ClientRepository(Flight::db()));
        $client = $auth->authenticate($tel, $password);
        if (!$client) {
            Flight::response()->status(401);
            Flight::render('auth/client-login', [
                'tel' => $tel,
                'errors' => ['password' => 'Numéro de téléphone ou mot de passe incorrect.'],
            ]);
            return;
        }

        self::startSession($client);
    }

    public static function register(): void
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (isset($_SESSION['client'])) {
            Flight::redirect('/client/departs');
            return;
        }
        $form = ['name' => '', 'tel' => '', 'errors' => []];
        if (Flight::request()->method === 'POST') {
            if (!AuthController::hasValidToken()) {
                Flight::halt(403, 'Jeton de formulaire invalide. Rechargez la page.');
                return;
            }
            $data = Flight::request()->data;
            $form['name'] = ClientValidation::text($data->name);
            $form['tel'] = ClientValidation::text($data->tel);
            $tel = ClientAuthService::normalizeTel($form['tel']);
            $password = $data->password;
            $form['errors'] = array_filter([
                'name' => ClientValidation::nameError($form['name'], 100),
                'tel' => $tel === null || strlen($form['tel']) > 40 ? 'Saisissez un numéro de téléphone valide.' : null,
                'password' => ClientValidation::newPasswordError($password),
            ]);
            if (!$form['errors']) {
                $clients = new ClientRepository(Flight::db());
                $client = $clients->create($form['name'], $tel, password_hash($password, PASSWORD_DEFAULT));
                if ($client) {
                    self::startSession($client);
                    return;
                }
                $form['errors']['tel'] = 'Un compte utilise déjà ce numéro de téléphone.';
            }
            Flight::response()->status(422);
        }
        Flight::render('auth/client-register', $form);
    }

    public static function logout(): void
    {
        if (!AuthController::hasValidToken()) {
            Flight::halt(403, 'Jeton de formulaire invalide. Rechargez la page.');
            return;
        }
        $_SESSION = [];
        session_regenerate_id(true);
        Flight::redirect('/');
    }

    private static function startSession(array $client): void
    {
        session_regenerate_id(true);
        $_SESSION = ['client' => $client, 'csrf_token' => bin2hex(random_bytes(32))];
        Flight::redirect('/client/departs');
    }
}
