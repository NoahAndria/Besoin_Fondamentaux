<?php

namespace app\controllers;

use app\repositories\ArchiveRepository;
use Flight;

class ArchiveController
{
    public static function index(): void
    {
        if (!self::authorize()) {
            return;
        }
        $restored = $_SESSION['archive_restored'] ?? false;
        unset($_SESSION['archive_restored']);
        Flight::render('archives/index', [
            'entries' => (new ArchiveRepository(Flight::db()))->findAll(),
            'restored' => $restored,
        ]);
    }

    public static function restore(string $type, string $id): void
    {
        if (!self::authorize(true)) {
            return;
        }
        if (!(new ArchiveRepository(Flight::db()))->restore($type, $id)) {
            Flight::halt(404, 'Élément supprimé introuvable.');
            return;
        }
        $_SESSION['archive_restored'] = true;
        Flight::redirect('/backoffice/suppressions');
    }

    public static function deleteCircuit(string $id): void
    {
        self::delete('circuits', $id);
    }

    public static function deleteVehicle(string $id): void
    {
        self::delete('vehicules', $id);
    }

    private static function delete(string $type, string $id): void
    {
        if (!self::authorize(true)) {
            return;
        }
        if (Flight::request()->data->confirm !== '1') {
            Flight::halt(422, 'Confirmez la suppression pour continuer.');
            return;
        }
        if (!(new ArchiveRepository(Flight::db()))->delete($type, $id)) {
            Flight::halt(404, 'Élément introuvable.');
            return;
        }
        Flight::redirect('/backoffice/' . $type);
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
