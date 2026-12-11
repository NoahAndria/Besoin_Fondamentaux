<?php

$requestUrl = '/mot-de-passe-oublie';
$resetUrl = '/reinitialiser-mot-de-passe';
$mail = 'test.reset+demo@example.com';
$clients = new app\repositories\ClientRepository($db);
$client = $clients->create('Client test de réinitialisation', '0340001020', password_hash('ancien-mot-de-passe', PASSWORD_DEFAULT), $mail);
$directory = sys_get_temp_dir() . '/transport-reset-' . bin2hex(random_bytes(8));
mkdir($directory, 0700);
$inbox = $directory . '/testreset+demoexamplecom.html';
$oldInbox = getenv('TRANSPORT_INBOX_DIR');
putenv('TRANSPORT_INBOX_DIR=' . $directory);

try {
    assert(request('GET', $requestUrl)[0] === 200);
    assert(request('POST', $requestUrl, ['mail' => $mail])[0] === 403);
    $form = ['csrf_token' => $_SESSION['csrf_token']];
    [$status, , $body] = request('POST', $requestUrl, $form + ['mail' => 'unknown@example.com']);
    assert($status === 422 && strpos($body, 'Aucun compte client') !== false && !file_exists($inbox));

    [$status, $headers] = request('POST', $requestUrl, $form + ['mail' => strtoupper($mail)]);
    assert($status === 303 && $headers['Location'] === $requestUrl . '/demande-envoyee');
    assert(strpos(request('GET', $headers['Location'])[2], '<h1>Demande de réinitialisation de mot de passe envoyé</h1>') !== false);
    $html = file_get_contents($inbox);
    assert(strpos($html, 'href="styles.css"') !== false && strpos($html, '<style>') === false);
    assert(preg_match('~href="https?://[^"]+' . $resetUrl . '\?token=([a-f0-9]{64})"~', $html, $matches) === 1);
    $token = $matches[1];
    $row = $db->query('SELECT * FROM password_reset_token ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    assert((int) $row['user_id'] === $client['id'] && $row['token_hash'] === hash('sha256', $token));
    assert($row['used_at'] === null && strtotime($row['expires_at']) > time());

    putenv('TRANSPORT_INBOX_DIR=' . $directory . '/absent');
    assert(request('POST', $requestUrl, $form + ['mail' => $mail])[0] === 500);
    assert((int) $db->query('SELECT COUNT(*) FROM password_reset_token')->fetchColumn() === 1);
    assert(request('GET', $resetUrl . '?token=' . $token)[0] === 200);
    putenv('TRANSPORT_INBOX_DIR=' . $directory);

    assert(request('POST', $requestUrl, $form + ['mail' => $mail])[0] === 303);
    assert(request('GET', $resetUrl . '?token=' . $token)[0] === 410);
    assert(preg_match('/\?token=([a-f0-9]{64})"/', file_get_contents($inbox), $matches) === 1);
    $token = $matches[1];
    [$status, $headers, $body] = request('GET', $resetUrl . '?token=' . $token);
    assert($status === 200 && $headers['Referrer-Policy'] === 'no-referrer' && strpos($body, 'name="confirm_password"') !== false);
    $password = ['token' => $token, 'new_password' => 'nouveau-mot-de-passe', 'confirm_password' => 'nouveau-mot-de-passe'];
    assert(request('POST', $resetUrl, $password)[0] === 403);
    [$status, , $body] = request('POST', $resetUrl, $form + array_replace($password, ['confirm_password' => 'autre-mot-de-passe']));
    assert($status === 422 && strpos($body, 'id="confirm_password-error"') !== false);
    assert(password_verify('ancien-mot-de-passe', $clients->findPasswordHash((string) $client['id'])));
    assert(request('POST', $resetUrl, $form + $password)[1]['Location'] === '/login');
    assert($db->query('SELECT used_at FROM password_reset_token ORDER BY id DESC LIMIT 1')->fetchColumn() !== null);
    assert(request('POST', $resetUrl, $form + $password)[0] === 410);
    assert(strpos(request('GET', '/login')[2], 'Votre mot de passe a été réinitialisé.') !== false);
    assert(request('POST', '/login', $form + ['mail' => $mail, 'password' => 'ancien-mot-de-passe'])[0] === 401);
    assert(request('POST', '/login', $form + ['mail' => $mail, 'password' => 'nouveau-mot-de-passe'])[0] === 303);
} finally {
    putenv($oldInbox === false ? 'TRANSPORT_INBOX_DIR' : 'TRANSPORT_INBOX_DIR=' . $oldInbox);
    if (is_file($inbox)) {
        unlink($inbox);
    }
    rmdir($directory);
    $db->prepare('DELETE FROM client WHERE id = ?')->execute([$client['id']]);
    $_SESSION = [];
}
