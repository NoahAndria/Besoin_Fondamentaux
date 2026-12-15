<?php

// Runs from smoke.php against its isolated database and authenticated session.
$token = ['csrf_token' => $_SESSION['csrf_token']];
$savedSession = $_SESSION;
unset($_SESSION['user']);
foreach ([['POST', '/tasks'], ['POST', '/tasks/1/details'], ['POST', '/tasks/1/details/1/complete'],
    ['GET', '/tasks/1/edit'], ['POST', '/tasks/1/edit'], ['POST', '/tasks/1/delete']] as [$method, $url]) {
    assert(request($method, $url, $token)[1]['Location'] === '/backoffice/login');
}
$_SESSION = $savedSession;

foreach (['', '   ', ['bad'], str_repeat('a', 201), "bad\nname", "bad\xFFname"] as $name) {
    assert(request('POST', '/tasks', $token + ['title' => $name])[0] === 422);
}
assert(app\models\Task::findAll() === []);
assert(request('POST', '/tasks', $token + ['title' => '  Test task  '])[1]['Location'] === '/tasks');
$taskId = (string) $db->lastInsertId();
assert(app\models\Task::findById($taskId)['title'] === 'Test task');
assert((int) app\models\Task::findById($taskId)['done'] === 0);
assert(strpos(request('GET', '/tasks')[2], 'data-open-dialog="add-task"') !== false);
assert(request('POST', '/tasks/' . $taskId . '/details', $token + ['description' => ['bad']])[0] === 422);
assert(request('POST', '/tasks/' . $taskId . '/details', $token + ['description' => 'Subtask 1'])[1]['Location'] === '/tasks/' . $taskId . '?page=1');
for ($i = 2; $i <= 21; $i++) {
    app\models\TaskDetail::addDetail($taskId, 'Subtask ' . $i);
}
$allDetails = $db->query('SELECT id, description FROM task_details WHERE task_id = ' . $taskId . ' ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
$detailIds = array_keys($allDetails);
$firstId = $detailIds[0];
$lastId = $detailIds[20];
foreach ([1 => 10, 2 => 10, 3 => 1] as $page => $count) {
    $response = request('GET', '/tasks/' . $taskId . '?page=' . $page);
    assert($response[0] === 200 && substr_count($response[2], 'data-completion') === $count);
    assert(strpos($response[2], 'Page ' . $page . ' of 3') !== false);
    $response = request('GET', '/tasks/' . $taskId . '/edit?page=' . $page);
    assert($response[0] === 200 && substr_count($response[2], 'name="details[') === $count);
}
assert(strpos(request('GET', '/tasks/' . $taskId . '?page=2')[2], 'Subtask 21') === false);
foreach (['0', '-1', 'abc', '1.5', '99999999999999999999999999', '%5B%5D=1'] as $invalid) {
    $query = $invalid === '%5B%5D=1' ? 'page[]=1' : 'page=' . $invalid;
    assert(request('GET', '/tasks/' . $taskId . '?' . $query)[0] === 400);
}
assert(request('GET', '/tasks/' . $taskId . '?page=4')[0] === 404);
$otherId = (string) app\models\Task::creer(['title' => 'Other task']);
app\models\TaskDetail::addDetail($otherId, 'Other subtask');
$otherDetailId = (string) $db->lastInsertId();

foreach (['/tasks', '/tasks/' . $taskId . '/details', '/tasks/' . $taskId . '/edit',
    '/tasks/' . $taskId . '/delete', '/tasks/' . $taskId . '/details/' . $firstId . '/complete'] as $url) {
    assert(request('POST', $url, ['title' => 'Bad', 'description' => 'Bad', 'confirm' => '1', 'completed' => '1'])[0] === 403);
}
$completeUrl = '/tasks/' . $taskId . '/details/' . $firstId . '/complete';
assert(request('GET', $completeUrl)[0] === 405);
foreach (['yes', ['1'], null] as $value) {
    assert(request('POST', $completeUrl, $token + ['completed' => $value])[0] === 422);
}
assert(request('POST', '/tasks/' . $otherId . '/details/' . $firstId . '/complete', $token + ['completed' => '1'])[0] === 404);
$before = gmdate('Y-m-d H:i:s');
assert(request('POST', $completeUrl, $token + ['completed' => '1'])[0] === 303);
$completion = $db->query('SELECT completion_date FROM task_details WHERE id = ' . $firstId)->fetchColumn();
assert($completion >= $before && $completion <= gmdate('Y-m-d H:i:s'));
$db->exec("UPDATE task_details SET completion_date = '2020-01-01 00:00:00' WHERE id = " . $firstId);
request('POST', $completeUrl, $token + ['completed' => '1']);
assert($db->query('SELECT completion_date FROM task_details WHERE id = ' . $firstId)->fetchColumn() === '2020-01-01 00:00:00');
$db->exec('UPDATE task_details SET completion_date = CURRENT_TIMESTAMP WHERE task_id = ' . $taskId . ' AND id != ' . $lastId);
assert((int) app\models\Task::findById($taskId)['done'] === 0);
assert(request('POST', '/tasks/' . $taskId . '/details/' . $lastId . '/complete?page=3', $token + ['completed' => '1'])[1]['Location'] === '/tasks/' . $taskId . '?page=3');
assert((int) app\models\Task::findById($taskId)['done'] === 1);
assert(strpos(request('GET', '/tasks/' . $taskId)[2], '<p class="status">Done</p>') !== false);
request('POST', $completeUrl, $token + ['completed' => '0']);
assert($db->query('SELECT completion_date FROM task_details WHERE id = ' . $firstId)->fetchColumn() === null);
assert((int) app\models\Task::findById($taskId)['done'] === 0);

$editDetails = array_slice($allDetails, 0, 10, true);
$editDetails[$firstId] = 'Renamed subtask';
assert(request('POST', '/tasks/' . $taskId . '/edit', $token + ['title' => 'Renamed task', 'details' => $editDetails])[1]['Location'] === '/tasks');
assert(app\models\Task::findById($taskId)['title'] === 'Renamed task');
assert($db->query('SELECT description FROM task_details WHERE id = ' . $firstId)->fetchColumn() === 'Renamed subtask');
assert(app\models\TaskDetail::findDetails($taskId, 3)[0]['description'] === 'Subtask 21');
$invalidDetails = $editDetails;
$invalidDetails[$firstId] = '';
assert(request('POST', '/tasks/' . $taskId . '/edit', $token + ['title' => 'Must not save', 'details' => $invalidDetails])[0] === 422);
unset($invalidDetails[$firstId]);
$invalidDetails[$otherDetailId] = 'Cross-task change';
assert(request('POST', '/tasks/' . $taskId . '/edit', $token + ['title' => 'Must not save', 'details' => $invalidDetails])[0] === 422);
assert(request('POST', '/tasks/' . $taskId . '/edit', $token + ['title' => ['bad'], 'details' => $editDetails])[0] === 422);
assert(app\models\Task::findById($taskId)['title'] === 'Renamed task');
try {
    app\models\Task::update($taskId, 'Must roll back', [$firstId => 'Must roll back', $otherDetailId => 'Cross-task change']);
    assert(false, 'Invalid edits must roll back the whole save.');
} catch (DomainException $exception) {
    assert(app\models\Task::findById($taskId)['title'] === 'Renamed task');
    assert($db->query('SELECT description FROM task_details WHERE id = ' . $firstId)->fetchColumn() === 'Renamed subtask');
}
assert(request('GET', '/tasks/' . $taskId . '/delete')[0] === 405);
foreach (['/tasks', '/tasks/' . $taskId] as $url) {
    $body = request('GET', $url)[2];
    assert(strpos($body, '<dialog id="delete-task-' . $taskId . '"') !== false);
    assert(strpos($body, 'data-open-dialog="delete-task-' . $taskId . '"') !== false);
}
assert(app\models\Task::findById($taskId) !== null);
assert(request('POST', '/tasks/' . $taskId . '/delete', $token)[0] === 422);
assert(request('POST', '/tasks/' . $taskId . '/delete', $token + ['confirm' => ['1']])[0] === 422);
assert(request('POST', '/tasks/' . $taskId . '/delete', $token + ['confirm' => '1'])[1]['Location'] === '/tasks');
assert(app\models\Task::findById($taskId) === null && app\models\TaskDetail::findDetails($taskId, 1) === []);
assert($db->query('SELECT deleted_at FROM tasks WHERE id = ' . $taskId)->fetchColumn() !== null);
assert((int) $db->query('SELECT count(*) FROM task_details WHERE task_id = ' . $taskId)->fetchColumn() === 21);
assert(app\models\Task::findById($otherId) !== null);
assert(request('POST', '/tasks/' . $taskId . '/details', $token + ['description' => 'Missing'])[0] === 404);
assert(request('POST', $completeUrl, $token + ['completed' => '1'])[0] === 404);
assert(strpos(request('GET', '/backoffice/suppressions')[2], 'Renamed task') !== false);
$restoreUrl = '/backoffice/suppressions/taches/' . $taskId . '/restaurer';
assert(request('POST', $restoreUrl)[0] === 403);
assert(request('POST', $restoreUrl, $token)[1]['Location'] === '/backoffice/suppressions');
assert(app\models\Task::findById($taskId)['title'] === 'Renamed task' && count(app\models\TaskDetail::findDetails($taskId, 3)) === 1);
assert($db->query('SELECT deleted_at FROM tasks WHERE id = ' . $taskId)->fetchColumn() === null);

$db = new flight\database\SimplePdo('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../sql/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../sql/seed.sql'));
$paginationId = (string) $db->query("SELECT id FROM tasks WHERE title = 'Pagination test (35 subtasks)'")->fetchColumn();
assert(count(app\models\Task::findAll()) === 4);
assert((int) app\models\Task::findById($paginationId)['detail_count'] === 35);
foreach ([1 => 10, 2 => 10, 3 => 10, 4 => 5] as $page => $count) {
    $response = request('GET', '/tasks/' . $paginationId . '?page=' . $page);
    assert($response[0] === 200 && substr_count($response[2], 'data-completion') === $count);
    assert(strpos($response[2], 'Page ' . $page . ' of 4') !== false);
    assert(strpos($response[2], '<ol') === false);
    assert(count(app\models\TaskDetail::findDetails($paginationId, $page)) === $count);
}
assert(app\models\TaskDetail::findDetails($paginationId, 4)[4]['description'] === 'Subtask 35');
echo "Task creation, editing, confirmation, completion and pagination tests passed.\n";
