<?php

use app\controllers\AuthController;
use app\controllers\ClientAuthController;
use app\controllers\ClientController;
use app\controllers\CircuitController;
use app\controllers\VehiculeController;
use app\controllers\AdminUserController;
use app\controllers\HomeController;
use app\controllers\TaskController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'showHome']);
    $router->get('/login', [ClientAuthController::class, 'showLogin']);
    $router->post('/login', [ClientAuthController::class, 'login']);
    $router->post('/client/logout', [ClientAuthController::class, 'logout']);
    $router->get('/backoffice/login', [AuthController::class, 'showLogin']);
    $router->post('/backoffice/login', [AuthController::class, 'login']);
    $router->get('/backoffice/circuits', [CircuitController::class, 'index']);
    $router->get('/backoffice/circuits/create', [CircuitController::class, 'create']);
    $router->post('/backoffice/circuits/create', [CircuitController::class, 'create']);
    $router->get('/backoffice/circuits/@id:[1-9][0-9]*/edit', [CircuitController::class, 'edit']);
    $router->post('/backoffice/circuits/@id:[1-9][0-9]*/edit', [CircuitController::class, 'edit']);
    $router->get('/backoffice/vehicules', [VehiculeController::class, 'index']);
    $router->get('/backoffice/vehicules/create', [VehiculeController::class, 'create']);
    $router->post('/backoffice/vehicules/create', [VehiculeController::class, 'create']);
    $router->get('/backoffice/vehicules/@id:[1-9][0-9]*/edit', [VehiculeController::class, 'edit']);
    $router->post('/backoffice/vehicules/@id:[1-9][0-9]*/edit', [VehiculeController::class, 'edit']);
    $router->get('/backoffice/clients', [ClientController::class, 'index']);
    $router->get('/backoffice/clients/@id:[1-9][0-9]*/edit', [ClientController::class, 'edit']);
    $router->post('/backoffice/clients/@id:[1-9][0-9]*/edit', [ClientController::class, 'edit']);
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->get('/user-page', [HomeController::class, 'showUserPage']);
    $router->get('/admin-page', [HomeController::class, 'showAdminPage']);
    $router->get('/tasks', [TaskController::class, 'index']);
    $router->post('/tasks', [TaskController::class, 'create']);
    $router->post('/tasks/@id:[0-9]+/details', [TaskController::class, 'addDetail']);
    $router->post('/tasks/@id:[0-9]+/details/@detailId:[0-9]+/complete', [TaskController::class, 'complete']);
    $router->get('/tasks/@id:[0-9]+/edit', [TaskController::class, 'edit']);
    $router->post('/tasks/@id:[0-9]+/edit', [TaskController::class, 'edit']);
    $router->post('/tasks/@id:[0-9]+/delete', [TaskController::class, 'delete']);
    $router->get('/tasks/@id:[0-9]+', [TaskController::class, 'show']);
    $router->get('/admin/users', [AdminUserController::class, 'index']);
    $router->post('/admin/users/@id:[1-9][0-9]*/toggle-active', [AdminUserController::class, 'toggleActive']);
}, [SecurityHeadersMiddleware::class]);
