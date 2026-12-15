<?php

// Runs from smoke.php against a fresh, isolated database.
$auditSavedDb = $db;
$auditSavedSession = $_SESSION;
$db = new flight\database\SimplePdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../sql/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../sql/seed.sql'));
$auditUrl = '/admin/journal';
$toggleUrl = '/admin/users/2/toggle-active';

foreach ([[], ['client' => ['id' => 1]]] as $session) {
    $_SESSION = $session;
    assert(request('GET', $auditUrl)[1]['Location'] === '/backoffice/login');
    assert(request('POST', $toggleUrl, ['csrf_token' => $_SESSION['csrf_token']])[1]['Location'] === '/backoffice/login');
}
$_SESSION = $auditSavedSession;
assert($_SESSION['user']['role'] === 'USER');
assert(request('GET', $auditUrl)[0] === 403);
assert(strpos(request('GET', '/user-page')[2], 'href="' . $auditUrl . '"') === false);
assert(request('POST', $toggleUrl, ['csrf_token' => $_SESSION['csrf_token']])[0] === 403);

$_SESSION = $adminSession;
[$status, $headers, $body] = request('GET', $auditUrl);
assert($status === 200 && $headers['Cache-Control'] === 'no-store');
assert(strpos($body, '<h1>Journal d’audit</h1>') !== false);
assert(strpos($body, 'Aucune entrée pour le moment.') !== false && strpos($body, '<table>') === false);
assert(strpos($body, 'href="' . $auditUrl . '" aria-current="page"') !== false);
assert(strpos(request('GET', '/admin-page')[2], 'href="' . $auditUrl . '"') !== false);
assert(request('POST', $auditUrl)[0] === 405);
assert(request('GET', '/backoffice/audit-log')[0] === 404);
$form = ['csrf_token' => $_SESSION['csrf_token']];
assert(request('POST', $toggleUrl)[0] === 403);
assert(request('POST', $toggleUrl, ['csrf_token' => 'bad'])[0] === 403);
assert(request('POST', '/admin/users/' . $_SESSION['user']['id'] . '/toggle-active', $form)[0] === 403);
assert(request('POST', '/admin/users/999/toggle-active', $form)[0] === 404);
assert(request('GET', $toggleUrl)[0] === 405);
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === 0);

foreach ([0, 1] as $active) {
    assert(request('POST', $toggleUrl, $form)[1]['Location'] === '/admin/users');
    assert((int) $db->query('SELECT active FROM users WHERE id = 2')->fetchColumn() === $active);
    assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === $active + 1);
    assert($db->query('SELECT action_code, acteur_id, cible_type, cible_id FROM AuditLog ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_NUM)
        === ['STATUS_CHANGED', (int) $_SESSION['user']['id'], 'USER', 2]);
}
assert(preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z\z/', $db->query('SELECT date_action FROM AuditLog')->fetchColumn()) === 1);
$db->exec("CREATE TEMP TRIGGER reject_audit BEFORE INSERT ON AuditLog BEGIN SELECT RAISE(ABORT, 'Audit unavailable'); END");
try {
    app\models\User::toggleActive('2', (int) $_SESSION['user']['id']);
    assert(false, 'The user status must roll back if its audit entry cannot be saved.');
} catch (PDOException $exception) {
    assert(strpos($exception->getMessage(), 'Audit unavailable') !== false);
}
assert(!$db->inTransaction());
assert((int) $db->query('SELECT active FROM users WHERE id = 2')->fetchColumn() === 1);
assert((int) $db->query('SELECT COUNT(*) FROM AuditLog')->fetchColumn() === 2);
$db->exec('DROP TRIGGER reject_audit');

app\models\AuditLog::record('LOGIN_USER_FAILED', null, 'CLIENT', null);
app\models\AuditLog::record('LOGIN_BACKOFFICE_FAILED', null, 'USER', null);
app\models\AuditLog::record('<script>alert(1)</script>', null, '<b>untrusted</b>', null);
$entries = app\models\AuditLog::findPage([], 1)['entries'];
assert(array_column($entries, 'id') === [5, 4, 3, 2, 1]);
[$status, $headers, $body] = request('GET', $auditUrl);
assert($status === 200 && $headers['Cache-Control'] === 'no-store');
assert(substr_count($body, '<tr>') === count($entries) + 1);
assert(strpos($body, '<th scope="col">ID</th>') === false && substr_count($body, '<td>') === count($entries) * 5);
assert(strpos($body, 'LOGIN_USER_FAILED') !== false && strpos($body, 'LOGIN_BACKOFFICE_FAILED') !== false);
assert(strpos($body, 'STATUS_CHANGED') !== false && strpos($body, '<td>NULL</td>') !== false);
assert(strpos($body, 'Date (UTC)') !== false && strpos($body, $entries[0]['date_action']) !== false);
assert(strpos($body, '&lt;script&gt;alert(1)&lt;/script&gt;') !== false && strpos($body, '<script>') === false);
assert(strpos($body, '&lt;b&gt;untrusted&lt;/b&gt;') !== false && strpos($body, '<b>untrusted</b>') === false);
assert(strpos($body, '&lt;script&gt;') < strpos($body, 'LOGIN_BACKOFFICE_FAILED'));
assert(strpos($body, 'password_hash') === false && strpos($body, '$2y$') === false);

$statement = $db->prepare('UPDATE AuditLog SET date_action = ? WHERE id = ?');
foreach ([1 => '2026-12-09T12:00:00.000Z', 2 => '2026-12-10T23:59:59.999Z',
    3 => '2026-12-10T00:00:00.000Z', 4 => '2026-12-11T00:00:00.000Z', 5 => '2026-12-12T12:00:00.000Z'] as $id => $date) {
    $statement->execute([$date, $id]);
}
$entries = array_column(app\models\AuditLog::findPage([], 1)['entries'], null, 'id');
foreach ([
    [[], [5, 4, 3, 2, 1]],
    [['action_code' => 'STATUS_CHANGED'], [2, 1]],
    [['action_code' => 'LOGIN_USER_FAILED'], [3]],
    [['action_code' => 'LOGIN_BACKOFFICE_FAILED'], [4]],
    [['date_debut' => '2026-12-10', 'date_fin' => '2026-12-10'], [3, 2]],
    [['date_debut' => '2026-12-11'], [5, 4]],
    [['date_fin' => '2026-12-10'], [3, 2, 1]],
    [['action_code' => 'STATUS_CHANGED', 'date_debut' => '2026-12-10', 'date_fin' => '2026-12-11'], [2]],
    [['action_code' => 'LOGIN_USER_FAILED', 'date_debut' => '2026-12-11'], []],
    [['date_debut' => '2024-02-29', 'date_fin' => '2024-02-29'], []],
    [['action_code' => '<script>alert(1)</script>'], [5]],
] as [$query, $expected]) {
    [$status, $headers, $body] = request('GET', $auditUrl . '?' . http_build_query($query));
    assert($status === 200 && $headers['Cache-Control'] === 'no-store');
    preg_match_all('~<td>([0-9]{4}-[0-9]{2}-[0-9]{2}T[^<]+)</td>\s*</tr>~', $body, $rows);
    assert($rows[1] === array_map(fn($id) => $entries[$id]['date_action'], $expected), json_encode($query));
    assert(strpos($body, 'method="get" action="/admin/journal"') !== false);
    assert(strpos($body, 'href="/admin/journal" aria-current="page"') !== false);
    assert(strpos($body, '<script>') === false);
    if (!$expected) {
        assert(strpos($body, 'Aucune entrée ne correspond à ces filtres.') !== false);
        assert(strpos($body, 'href="/admin/journal">Réinitialiser</a>') !== false);
    }
}
$body = request('GET', $auditUrl . '?action_code=STATUS_CHANGED&date_debut=2026-12-10&date_fin=2026-12-11')[2];
assert(strpos($body, 'value="STATUS_CHANGED" selected>') !== false);
assert(strpos($body, 'type="date" name="date_debut" value="2026-12-10"') !== false);
assert(strpos($body, 'type="date" name="date_fin" value="2026-12-11"') !== false);
foreach (['action_code[]=STATUS_CHANGED', 'action_code=UNKNOWN', "action_code=' OR 1=1 --",
    'date_debut[]=2026-12-10', 'date_fin[]=2026-12-11', 'date_debut=invalid', 'date_fin=2026-02-30',
    'date_debut=2026-02-29', 'date_fin=2026-13-01', 'date_debut=0000-01-01', 'date_fin=2026-1-01',
    'date_debut=2026-12-11&date_fin=2026-12-10'] as $query) {
    assert(request('GET', $auditUrl . '?' . $query)[0] === 400, $query);
}
assert(app\models\AuditLog::findPage([], 1)['total'] === 5);
assert(strpos(request('GET', $auditUrl)[2], 'class="pagination"') === false);
assert(request('GET', $auditUrl . '?page=2')[0] === 404);
foreach (['0', '-1', 'abc', '1.5', '999999999999999999999999', ''] as $invalid) {
    assert(request('GET', $auditUrl . '?page=' . $invalid)[0] === 400);
}
assert(request('GET', $auditUrl . '?page[]=1')[0] === 400);

for ($index = 0; $index < 21; $index++) {
    app\models\AuditLog::record('STATUS_CHANGED', (int) $_SESSION['user']['id'], 'USER', 100 + $index);
}
$db->exec("UPDATE AuditLog SET date_action = '2026-12-10T12:00:00.000Z' WHERE id > 5");
foreach ([1 => range(26, 17), 2 => range(16, 7), 3 => range(6, 1)] as $page => $expected) {
    $result = app\models\AuditLog::findPage([], $page);
    assert($result['total'] === 26 && array_column($result['entries'], 'id') === $expected);
    [$status, , $body] = request('GET', $auditUrl . '?page=' . $page);
    assert($status === 200 && substr_count($body, '<tr>') === count($expected) + 1);
    assert(strpos($body, 'Page ' . $page . ' sur 3') !== false);
    assert((strpos($body, 'rel="prev"') !== false) === ($page > 1));
    assert((strpos($body, 'rel="next"') !== false) === ($page < 3));
}
assert(request('GET', $auditUrl . '?page=4')[0] === 404);
$query = ['action_code' => 'STATUS_CHANGED', 'date_debut' => '2026-12-10', 'date_fin' => '2026-12-10'];
$url = $auditUrl . '?' . http_build_query($query);
foreach ([1 => 10, 2 => 10, 3 => 2] as $page => $count) {
    [$status, , $body] = request('GET', $url);
    assert($status === 200 && substr_count($body, '<tr>') === $count + 1);
    assert(strpos($body, 'Page ' . $page . ' sur 3') !== false);
    if ($page < 3) {
        assert(preg_match('~href="([^"]+)" rel="next"~', $body, $link) === 1);
        $url = html_entity_decode($link[1], ENT_QUOTES, 'UTF-8');
        parse_str(parse_url($url, PHP_URL_QUERY), $linkQuery);
        assert($linkQuery === $query + ['page' => (string) ($page + 1)]);
    }
    if ($page > 1) {
        assert(preg_match('~href="([^"]+)" rel="prev"~', $body, $link) === 1);
        parse_str(parse_url(html_entity_decode($link[1], ENT_QUOTES, 'UTF-8'), PHP_URL_QUERY), $linkQuery);
        assert($linkQuery === $query + ['page' => (string) ($page - 1)]);
    }
}
$result = app\models\AuditLog::findPage($query, 3);
assert($result['total'] === 22 && array_column($result['entries'], 'id') === [6, 2]);
assert(request('GET', $auditUrl . '?action_code=LOGIN_USER_FAILED&page=2')[0] === 404);
assert(request('GET', $auditUrl . '?date_fin=2020-01-01')[0] === 200);
assert(request('GET', $auditUrl . '?date_fin=2020-01-01&page=2')[0] === 404);
assert(preg_match('~<form method="get" action="/admin/journal"[^>]*>(.*?)</form>~s', $body, $formHtml) === 1);
assert(strpos($formHtml[1], 'name="page"') === false);

$db = $auditSavedDb;
$_SESSION = $auditSavedSession;
echo "User status audit, rollback and admin audit page tests passed.\n";
