<?php

// Copy to config.php for local settings. Keep real credentials out of git.
date_default_timezone_set('UTC');
error_reporting(E_ALL);

$app = Flight::app();
if (!defined('PROJECT_ROOT')) {
    define('PROJECT_ROOT', dirname(__DIR__, 2));
}
$app->path(PROJECT_ROOT);
$app->set('flight.base_url', '/');
$app->set('flight.case_sensitive', false);
$app->set('flight.log_errors', true);
$app->set('flight.handle_errors', false); // Tracy handles errors.
$app->set('flight.views.path', PROJECT_ROOT . '/app/views');
$app->set('flight.views.extension', '.php');
$app->set('flight.content_length', false);
$app->set('csp_nonce', bin2hex(random_bytes(16)));

return [
    // Import sql/users.sql, then set your MySQL credentials here.
    'database' => [
        'host' => '127.0.0.1',
        'dbname' => 'example',
        'user' => 'root',
        'password' => '',
    ],
    'runway' => [
        'index_root' => 'public/index.php',
        'app_root' => 'app/',
    ],
];
