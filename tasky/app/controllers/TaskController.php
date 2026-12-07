<?php

namespace app\controllers;

use app\repositories\TaskRepository;
use Flight;

class TaskController
{
    public static function index(): void
    {
        if (!isset($_SESSION['user'])) {
            Flight::redirect('/login');
            return;
        }

        $tasks = new TaskRepository(Flight::db());
        Flight::response()->header('Cache-Control', 'no-store');
        Flight::render('tasks/index', ['tasks' => $tasks->findAll()]);
    }

    public static function show(string $id): void
    {
        if (!isset($_SESSION['user'])) {
            Flight::redirect('/login');
            return;
        }

        $tasks = new TaskRepository(Flight::db());
        $task = $tasks->findById($id);
        if (!$task) {
            Flight::halt(404, 'Task not found.');
            return;
        }

        Flight::response()->header('Cache-Control', 'no-store');
        Flight::render('tasks/details', [
            'task' => $task,
            'details' => $tasks->findDetails($id),
        ]);
    }
}
