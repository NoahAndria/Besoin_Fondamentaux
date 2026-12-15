<?php

require __DIR__ . '/../vendor/autoload.php';

ob_start();
require __DIR__ . '/models.php';
session_save_path(sys_get_temp_dir());
session_start(['use_cookies' => false, 'cache_limiter' => '']);

$app = Flight::app();
$config = require __DIR__ . '/../app/config/config.php';
require __DIR__ . '/../app/config/services.php';
$db = $app->db();
assert($db instanceof flight\database\SimplePdo);
assert($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite');
assert($db->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC)['file'] === realpath($config['database']['path']));
assert((int) $db->query('PRAGMA foreign_keys')->fetchColumn() === 1);
assert($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok');
assert($db->query('PRAGMA foreign_key_check')->fetchAll() === []);
assert((int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name IN ('roles', 'users', 'tasks', 'task_details')")->fetchColumn() === 4);

$db = new flight\database\SimplePdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../sql/schema.sql'));
foreach (['roles', 'users', 'AuditLog', 'tasks', 'task_details', 'client', 'password_reset_token', 'marque', 'categorie', 'circuit', 'vehicule', 'circuit_vehicule', 'reservation'] as $table) {
    assert((int) $db->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn() === 0);
}
$db->exec(file_get_contents(__DIR__ . '/../sql/seed.sql'));
assert((int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 3);
$accounts = $db->query('SELECT u.email, r.label AS role FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.id')->fetchAll(PDO::FETCH_ASSOC);
assert(count($accounts) === 3);
assert($db->query("SELECT email FROM users WHERE email = 'ADMIN@EXAMPLE.COM'")->fetchColumn() === 'admin@example.com');

assert((int) $db->query('SELECT COUNT(*) FROM tasks')->fetchColumn() === 4);
assert($db->query('SELECT COUNT(*) FROM task_details GROUP BY task_id ORDER BY task_id')->fetchAll(PDO::FETCH_COLUMN) === [3, 3, 3, 35]);
assert((int) $db->query('SELECT COUNT(*) FROM task_details WHERE completion_date IS NULL')->fetchColumn() === 44);
assert((int) $db->query('SELECT COUNT(*) FROM client')->fetchColumn() === 3);
assert((int) $db->query('SELECT COUNT(*) FROM vehicule')->fetchColumn() === 4);
assert((int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn() === 3);
assert($db->query('PRAGMA foreign_key_check')->fetchAll() === []);
try {
    $db->exec("INSERT INTO task_details (task_id, description) VALUES (999, 'Invalid task')");
    assert(false, 'Foreign keys must reject orphan details.');
} catch (PDOException $exception) {
    assert($exception->getCode() === '23000');
}

$db->exec("DELETE FROM task_details; DELETE FROM tasks;
    INSERT INTO tasks (id, title) VALUES (1, 'Set up workspace'), (2, 'Prepare project launch'), (3, 'Empty task');
    INSERT INTO task_details (id, task_id, description) VALUES (1, 1, 'Buy a notebook.'), (2, 1, 'Configure the editor.'), (3, 2, 'Review requirements.');");

function request(string $method, string $url, array $data = []): array
{
    global $db;
    Flight::setEngine(new flight\Engine());
    $_SERVER['REQUEST_METHOD'] = $method;
    $_SERVER['REQUEST_URI'] = $url;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_POST = $data;
    parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $_GET);
    $_SESSION['csrf_token'] = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
    Flight::map('db', function () use (&$db) { return $db; });
    Flight::map('halt', function ($code, $message) { Flight::app()->_halt($code, $message, false); });
    ob_start();
    require __DIR__ . '/../public/index.php';
    $body = ob_get_clean();
    return [Flight::response()->status(), Flight::response()->headers(), $body];
}

Flight::map('db', function () use (&$db) { return $db; });

require __DIR__ . '/api.php';
require __DIR__ . '/clients.php';
require __DIR__ . '/client-profile.php';
require __DIR__ . '/password-reset.php';
require __DIR__ . '/reservations.php';
require __DIR__ . '/depart-filters.php';

assert(request('GET', '/')[0] === 200);
assert(request('GET', '/user-page')[1]['Location'] === '/backoffice/login');
assert(request('GET', '/admin-page')[1]['Location'] === '/backoffice/login');
assert(request('GET', '/tasks')[1]['Location'] === '/backoffice/login');
assert(request('GET', '/tasks/1')[1]['Location'] === '/backoffice/login');
assert(request('GET', '/admin/users')[1]['Location'] === '/backoffice/login');
assert(request('POST', '/admin/users/2/toggle-active')[1]['Location'] === '/backoffice/login');
[$status, $headers, $body] = request('GET', '/backoffice/login');
assert($status === 200 && strpos($body, '<h1>Backoffice login</h1>') !== false, var_export([$status, $headers, $body], true));
assert(strpos($body, 'action="/backoffice/login"') !== false);
assert(strpos($body, '>Log in to backoffice</button>') !== false);
assert($headers['X-Content-Type-Options'] === 'nosniff');
assert(strpos($body, 'src="/js/login-validation.js"') !== false);
assert(strpos($body, 'nonce="' . Flight::get('csp_nonce') . '"') !== false);
assert(request('POST', '/backoffice/login', ['email' => 'admin@example.com', 'password' => 'Admin123!'])[0] === 403);
$auditCount = (int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn();

foreach ([['admin@example.com', 'wrong'], ['missing@example.com', 'User123!'], ["' OR 1=1 --", 'Admin123!']] as [$email, $password]) {
    $response = request('POST', '/backoffice/login', ['email' => $email, 'password' => $password, 'csrf_token' => $_SESSION['csrf_token']]);
    assert($response[0] === 401 && strpos($response[2], 'Invalid email or password.') !== false);
    assert(!isset($_SESSION['user']));
}
assert(request('POST', '/backoffice/login', ['email' => ['bad'], 'password' => ['bad'], 'csrf_token' => $_SESSION['csrf_token']])[0] === 401);
$response = request('POST', '/backoffice/login', ['email' => '<script>alert(1)</script>', 'password' => 'bad', 'csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 401 && strpos($response[2], '<script>alert(1)</script>') === false);
$failedLogins = $db->query('SELECT * FROM AuditLog ORDER BY id DESC LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === $auditCount + 5);
foreach ($failedLogins as $entry) {
    assert($entry['action_code'] === 'LOGIN_BACKOFFICE_FAILED' && $entry['cible_type'] === 'USER');
    assert($entry['acteur_id'] === null && $entry['cible_id'] === null);
    assert($entry['id'] > 0 && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z\z/', $entry['date_action']) === 1);
}

foreach ($accounts as $account) {
    $role = $account['role'];
    $page = $role === 'ADMIN' ? '/admin-page' : '/user-page';
    $oldId = session_id();
    $oldToken = $_SESSION['csrf_token'];
    $response = request('POST', '/backoffice/login', ['email' => ' ' . $account['email'] . ' ', 'password' => $role === 'ADMIN' ? 'Admin123!' : 'User123!', 'csrf_token' => $oldToken]);
    assert($response[0] === 303 && $response[1]['Location'] === $page);
    assert(session_id() !== $oldId && $_SESSION['csrf_token'] !== $oldToken);
    assert($_SESSION['user']['role'] === $role && !isset($_SESSION['user']['password_hash']));
    assert(request('GET', '/')[1]['Location'] === $page);
    assert(request('GET', '/backoffice/login')[1]['Location'] === '/');
    $response = request('GET', $page);
    assert($response[0] === 200 && strpos($response[2], $account['email']) !== false);
    assert($response[1]['Cache-Control'] === 'no-store');
    assert(strpos($response[2], '<h1>My account</h1>') !== false);
    assert(strpos($response[2], '<dt>User ID</dt>') !== false && strpos($response[2], '<dd>' . $_SESSION['user']['id'] . '</dd>') !== false);
    assert(strpos($response[2], '<dd>' . $role . '</dd>') !== false);
    assert(strpos($response[2], 'aria-label="Main navigation"') !== false);
    assert(strpos($response[2], 'href="/tasks"') !== false);
    assert((strpos($response[2], 'href="/admin/users"') !== false) === ($role === 'ADMIN'));
    $adminResponse = request('GET', '/admin/users');
    assert($adminResponse[0] === ($role === 'ADMIN' ? 200 : 403));
    if ($role !== 'ADMIN') {
        assert(request('POST', '/admin/users/2/toggle-active', ['csrf_token' => $_SESSION['csrf_token']])[0] === 403);
        assert((int) $db->query('SELECT active FROM users WHERE id = 2')->fetchColumn() === 1);
    }
    assert(strpos($response[2], 'Set up workspace') === false);
    $response = request('GET', '/tasks');
    assert($response[0] === 200 && $response[1]['Cache-Control'] === 'no-store');
    assert(strpos($response[2], 'href="/">My account</a>') !== false);
    assert(strpos($response[2], '<h1>Tasks</h1>') !== false);
    assert(strpos($response[2], 'href="/tasks/1"') !== false && strpos($response[2], 'Set up workspace') !== false);
    assert(strpos($response[2], 'href="/tasks/2"') !== false && strpos($response[2], 'Prepare project launch') !== false);
    $response = request('GET', '/tasks/1');
    assert($response[0] === 200 && $response[1]['Cache-Control'] === 'no-store');
    assert(strpos($response[2], 'aria-label="Main navigation"') !== false);
    assert(strpos($response[2], 'href="/tasks">All tasks</a>') !== false);
    assert(strpos($response[2], 'action="/logout"') !== false);
    assert(strpos($response[2], 'Buy a notebook.') !== false && strpos($response[2], 'Configure the editor.') !== false);
    assert(strpos($response[2], 'Review requirements.') === false);
    $response = request('GET', '/tasks/2');
    assert($response[0] === 200 && strpos($response[2], 'Review requirements.') !== false);
    assert(strpos($response[2], 'Buy a notebook.') === false);
    assert(strpos(request('GET', '/tasks/3')[2], 'Aucun détail pour cette tâche pour le moment.') !== false);
    assert(request('GET', '/tasks/999')[0] === 404);
    assert(request('GET', '/tasks/not-a-number')[0] === 404);
    assert(request('GET', $role === 'ADMIN' ? '/user-page' : '/admin-page')[0] === 403);
    assert(request('POST', '/logout', ['csrf_token' => 'invalid'])[0] === 403);
    assert(isset($_SESSION['user']));
    assert(request('POST', '/logout', ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/backoffice/login');
    assert(!isset($_SESSION['user']));
    assert(request('GET', $page)[1]['Location'] === '/backoffice/login');
    assert(request('GET', '/tasks')[1]['Location'] === '/backoffice/login');
    assert(request('GET', '/tasks/1')[1]['Location'] === '/backoffice/login');
}
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === $auditCount + 5);

$regularUserId = $db->query("SELECT id FROM users WHERE email = 'user@example.com'")->fetchColumn();
$_SESSION['user'] = ['id' => $regularUserId, 'email' => 'user@example.com', 'role' => 'USER'];
$db->exec("INSERT INTO tasks (id, title) VALUES (4, '<script>alert(1)</script>');
    INSERT INTO task_details (id, task_id, description) VALUES (4, 4, '<script>alert(2)</script>');");
$body = request('GET', '/tasks')[2];
assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false);
assert(strpos($body, '<script>') === false);
$body = request('GET', '/tasks/4')[2];
assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false);
assert(strpos($body, '&lt;script&gt;alert(2)&lt;/script&gt;') !== false);
assert(strpos($body, '<script>') === false);
$db->exec('DELETE FROM task_details; DELETE FROM tasks;');
assert(strpos(request('GET', '/tasks')[2], 'Aucune tâche pour le moment.') !== false);
$statement = $db->prepare('UPDATE users SET email = ? WHERE id = ?');
$statement->execute(['<script>alert(3)</script>', $regularUserId]);
$body = request('GET', '/user-page')[2];
assert(strpos($body, '&lt;script&gt;alert(3)&lt;/script&gt;') !== false);
assert(strpos($body, '<script>') === false);
$statement->execute(['user@example.com', $regularUserId]);

$regularSession = $_SESSION;
$response = request('POST', '/backoffice/login', ['email' => 'admin@example.com', 'password' => 'Admin123!', 'csrf_token' => $_SESSION['csrf_token']]);
assert($response[1]['Location'] === '/admin-page');
$adminSession = $_SESSION;
$adminId = $_SESSION['user']['id'];
$toggleUrl = '/admin/users/' . $regularUserId . '/toggle-active';
$body = request('GET', '/admin/users')[2];
assert(strpos($body, '<h1>Users</h1>') !== false && strpos($body, 'user2@example.com') !== false);
assert(strpos($body, 'password_hash') === false && strpos($body, '$2y$') === false);
assert(strpos($body, 'disabled>Deactivate</button>') !== false);
$emptyUsers = Flight::view()->fetch('admin/users', ['users' => []]);
assert(strpos($emptyUsers, 'Aucun utilisateur pour le moment.') !== false);
assert(strpos($emptyUsers, '<table>') === false);
assert(request('POST', $toggleUrl)[0] === 403);
assert((int) $db->query('SELECT active FROM users WHERE id = 2')->fetchColumn() === 1);
assert(request('POST', '/admin/users/' . $adminId . '/toggle-active', ['csrf_token' => $_SESSION['csrf_token']])[0] === 403);
assert(request('POST', '/admin/users/0' . $adminId . '/toggle-active', ['csrf_token' => $_SESSION['csrf_token']])[0] === 404);
assert(request('POST', '/admin/users/999/toggle-active', ['csrf_token' => $_SESSION['csrf_token']])[0] === 404);
assert(request('GET', $toggleUrl)[0] === 405);
assert(request('POST', $toggleUrl, ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/admin/users');
assert((int) $db->query('SELECT active FROM users WHERE id = 2')->fetchColumn() === 0);
assert(strpos(request('GET', '/admin/users')[2], '>Activate</button>') !== false);

$_SESSION = $regularSession;
assert(request('GET', '/tasks')[1]['Location'] === '/backoffice/login');
assert(!isset($_SESSION['user']));
$auditCount = (int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn();
$response = request('POST', '/backoffice/login', ['email' => 'user@example.com', 'password' => 'wrong', 'csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 401 && strpos($response[2], 'Compte inactif') === false);
$response = request('POST', '/backoffice/login', ['email' => 'user@example.com', 'password' => 'User123!', 'csrf_token' => $_SESSION['csrf_token']]);
assert($response[0] === 403 && strpos($response[2], 'Compte inactif, contactez votre admin.') !== false);
assert(!isset($_SESSION['user']));
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === $auditCount + 2);
assert($db->query('SELECT action_code, acteur_id, cible_type, cible_id FROM AuditLog ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_NUM)
    === ['LOGIN_BACKOFFICE_FAILED', null, 'USER', null]);

$_SESSION = $adminSession;
assert(request('POST', $toggleUrl, ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/admin/users');
assert((int) $db->query('SELECT active FROM users WHERE id = 2')->fetchColumn() === 1);
$statement->execute(['<script>alert(4)</script>', $regularUserId]);
$body = request('GET', '/admin/users')[2];
assert(strpos($body, '&lt;script&gt;alert(4)&lt;/script&gt;') !== false && strpos($body, '<script>') === false);
$statement->execute(['user@example.com', $regularUserId]);
request('POST', '/logout', ['csrf_token' => $_SESSION['csrf_token']]);
request('GET', '/backoffice/login');
assert(request('POST', '/backoffice/login', ['email' => 'user@example.com', 'password' => 'User123!', 'csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/user-page');

require __DIR__ . '/audit-log.php';
require __DIR__ . '/tasks.php';
require __DIR__ . '/archives.php';
require __DIR__ . '/circuits.php';
require __DIR__ . '/vehicules.php';
require __DIR__ . '/backoffice-clients.php';
require __DIR__ . '/backoffice-reservations.php';
require __DIR__ . '/dashboard.php';

session_destroy();
echo "Login, task and admin user smoke tests passed.\n";
ob_end_flush();
