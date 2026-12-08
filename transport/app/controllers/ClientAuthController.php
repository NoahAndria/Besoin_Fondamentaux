<?php

namespace app\controllers;

use app\repositories\ClientRepository;
use app\services\ClientAuthService;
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
        Flight::render('auth/client-login', ['tel' => '', 'error' => '']);
    }

    public static function login(): void
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (!AuthController::hasValidToken()) {
            Flight::halt(403, 'Jeton de formulaire invalide. Rechargez la page.');
            return;
        }

        $tel = Flight::request()->data->tel;
        $password = Flight::request()->data->password;
        $client = null;
        if (is_string($tel) && is_string($password) && trim($tel) !== '' && $password !== '') {
            $auth = new ClientAuthService(new ClientRepository(Flight::db()));
            $client = $auth->authenticate($tel, $password);
        }
        if (!$client) {
            Flight::response()->status(401);
            Flight::render('auth/client-login', [
                'tel' => is_string($tel) ? $tel : '',
                'error' => 'Numéro de téléphone ou mot de passe incorrect.',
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
        $form = ['name' => '', 'tel' => '', 'error' => ''];
        if (Flight::request()->method === 'POST') {
            if (!AuthController::hasValidToken()) {
                Flight::halt(403, 'Jeton de formulaire invalide. Rechargez la page.');
                return;
            }
            $data = Flight::request()->data;
            $form['name'] = is_string($data->name) ? trim($data->name) : '';
            $form['tel'] = is_string($data->tel) ? trim($data->tel) : '';
            $tel = ClientAuthService::normalizeTel($form['tel']);
            $password = $data->password;
            if (preg_match('/\A[^\p{Cc}]{1,100}\z/u', $form['name']) !== 1) {
                $form['error'] = 'Saisissez un nom de 1 à 100 caractères.';
            } elseif ($tel === null) {
                $form['error'] = 'Saisissez un numéro de téléphone valide.';
            } elseif (!is_string($password) || strlen($password) > 72
                || preg_match('/\A[^\x00]{8,}\z/us', $password) !== 1) {
                $form['error'] = 'Choisissez un mot de passe d’au moins 8 caractères et de 72 octets au maximum.';
            } else {
                $clients = new ClientRepository(Flight::db());
                $client = $clients->create($form['name'], $tel, password_hash($password, PASSWORD_DEFAULT));
                if ($client) {
                    self::startSession($client);
                    return;
                }
                $form['error'] = 'Un compte utilise déjà ce numéro de téléphone.';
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
