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
            Flight::redirect('/');
            return;
        }
        Flight::render('auth/client-login', ['tel' => '', 'error' => '']);
    }

    public static function login(): void
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (!AuthController::hasValidToken()) {
            Flight::halt(403, 'Invalid form token. Reload the login page.');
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
                'error' => 'Invalid telephone number or password.',
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['client'] = $client;
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        Flight::redirect('/');
    }

    public static function logout(): void
    {
        if (!AuthController::hasValidToken()) {
            Flight::halt(403, 'Invalid form token. Reload the page.');
            return;
        }
        $_SESSION = [];
        session_regenerate_id(true);
        Flight::redirect('/login');
    }
}
