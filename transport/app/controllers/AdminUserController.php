<?php

namespace app\controllers;

use app\repositories\AuditLogRepository;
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
        if (!$users->toggleActive($id, $_SESSION['user']['id'])) {
            Flight::halt(404, 'User not found.');
            return;
        }
        Flight::redirect('/admin/users');
    }

    public static function auditLog(): void
    {
        Flight::response()->header('Cache-Control', 'no-store');
        if (!self::requireAdmin()) {
            return;
        }
        $auditLog = new AuditLogRepository(Flight::db());
        $actions = $auditLog->actionCodes();
        $filters = ['action_code' => '', 'date_debut' => '', 'date_fin' => ''];
        foreach ($filters as $field => $default) {
            $value = Flight::request()->query[$field] ?? $default;
            if (!is_string($value)) {
                Flight::halt(400, 'Filtres invalides.');
                return;
            }
            $filters[$field] = trim($value);
        }
        if ($filters['action_code'] !== '' && !in_array($filters['action_code'], $actions, true)) {
            Flight::halt(400, 'Type d’action invalide.');
            return;
        }
        foreach (['date_debut', 'date_fin'] as $field) {
            $date = $filters[$field];
            if ($date !== '' && (preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts) !== 1
                || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]))) {
                Flight::halt(400, 'Date invalide. Utilisez le format AAAA-MM-JJ.');
                return;
            }
        }
        if ($filters['date_debut'] !== '' && $filters['date_fin'] !== '' && $filters['date_debut'] > $filters['date_fin']) {
            Flight::halt(400, 'La date de début doit précéder ou être égale à la date de fin.');
            return;
        }
        Flight::render('admin/audit-log', [
            'entries' => $auditLog->findAll($filters), 'filters' => $filters, 'actions' => $actions,
        ]);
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
