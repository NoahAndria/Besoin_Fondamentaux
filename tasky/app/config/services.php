<?php

use flight\debug\tracy\TracyExtensionLoader;
use Tracy\Debugger;

Debugger::enable(null, PROJECT_ROOT . '/app/log');
Debugger::$strictMode = true;
if (Debugger::$showBar && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

$app->register('db', PDO::class, [
    'mysql:host=' . $config['database']['host'] . ';dbname=' . $config['database']['dbname'] . ';charset=utf8mb4',
    $config['database']['user'],
    $config['database']['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
]);
