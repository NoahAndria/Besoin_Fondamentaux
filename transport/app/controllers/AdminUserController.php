<?php

namespace app\controllers;

use app\repositories\UserRepository;
use Flight;

class AdminUserController
{
    public static function index(): void
    {
        if (!self::requireAdmin()) {
            return;
        }
        $users = new UserRepository(Flight::db());
        Flight::response()->header('Cache-Control', 'no-store');
        Flight::render('admin/users', ['users' => $users->findAll()]);
    }

    public static function toggleActive(string $id): void
    {
        if (!self::requireAdmin()) {
            return;
        }
        if (!AuthController::hasValidToken()) {
            Flight::halt(403, 'Invalid form token. Reload the page.');
            return;
        }
        if ((string) $_SESSION['user']['id'] === $id) {
            Flight::halt(403, 'You cannot deactivate your own account.');
            return;
        }
    
        $users = new UserRepository(Flight::db());
        if (!$users->toggleActive($id)) {
            Flight::halt(404, 'User not found.');
            return;
        }
        Flight::redirect('/admin/users');
    }

    private static function requireAdmin(): bool
    {
        if (!isset($_SESSION['user'])) {
            Flight::redirect('/backoffice/login');
            return false;
        }
        if ($_SESSION['user']['role'] !== 'ADMIN') {
            Flight::halt(403, 'Access denied.');
            return false;
        }
        return true;
    }
}
