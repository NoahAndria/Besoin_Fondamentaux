<?php

$profileUrl = '/client/profil';
$passwordUrl = $profileUrl . '/mot-de-passe';
foreach ([$profileUrl, $passwordUrl] as $url) {
    assert(request('GET', $url)[1]['Location'] === '/login');
    assert(request('POST', $url)[1]['Location'] === '/login');
}
$clients = new app\repositories\ClientRepository($db);
$profile = $clients->create('Rasoa', '0340001098', password_hash('ancien-secret', PASSWORD_DEFAULT), 'rasoa@example.com');
$_SESSION['client'] = $profile;
[$status, $headers, $body] = request('GET', $profileUrl);
assert($status === 200 && $headers['Cache-Control'] === 'no-store');
assert(strpos($body, 'value="Rasoa"') !== false && strpos($body, 'value="0340001098"') !== false);
assert(strpos($body, 'href="' . $passwordUrl . '"') !== false);

$profileForm = ['nom' => 'Rasoa R.', 'tel' => '+261 34 000 10 99', 'id' => '1'];
assert(request('POST', $profileUrl, $profileForm)[0] === 403);
$profileForm['csrf_token'] = $_SESSION['csrf_token'];
[$status, , $body] = request('POST', $profileUrl, array_replace($profileForm, ['nom' => '', 'tel' => 'incorrect']));
assert($status === 422 && strpos($body, 'id="nom-error"') !== false && strpos($body, 'id="tel-error"') !== false);
[$status, , $body] = request('POST', $profileUrl, array_replace($profileForm, ['tel' => '0300000001']));
assert($status === 422 && strpos($body, 'id="tel-error"') !== false);
assert(strpos($body, 'value="Rasoa R."') !== false);
assert($clients->findById((string) $profile['id']) === $profile);
assert(request('POST', $profileUrl, $profileForm)[1]['Location'] === $profileUrl);
assert($clients->findById((string) $profile['id'])['tel'] === '0340001099');
assert($clients->findById('1')['tel'] === '0300000001');
assert(strpos(request('GET', $profileUrl)[2], 'Votre profil a été mis à jour.') !== false);

$oldHash = $clients->findPasswordHash((string) $profile['id']);
$passwordForm = ['current_password' => 'ancien-secret', 'new_password' => 'nouveau-secret', 'confirm_password' => 'nouveau-secret'];
assert(request('POST', $passwordUrl, $passwordForm)[0] === 403);
$passwordForm['csrf_token'] = $_SESSION['csrf_token'];
[$status, , $body] = request('POST', $passwordUrl, array_replace($passwordForm, [
    'current_password' => 'secret-incorrect', 'new_password' => 'court', 'confirm_password' => 'différent',
]));
assert($status === 422 && strpos($body, 'id="current_password-error"') !== false);
assert(strpos($body, 'id="new_password-error"') !== false && strpos($body, 'id="confirm_password-error"') !== false);
assert(strpos($body, 'secret-incorrect') === false);
assert($clients->findPasswordHash((string) $profile['id']) === $oldHash);
assert(request('POST', $passwordUrl, $passwordForm)[1]['Location'] === $profileUrl);
assert($_SESSION['csrf_token'] !== $passwordForm['csrf_token']);
assert(strpos(request('GET', $profileUrl)[2], 'Votre mot de passe a été mis à jour.') !== false);
request('POST', '/client/logout', ['csrf_token' => $_SESSION['csrf_token']]);
request('GET', '/login');
$loginForm = ['mail' => $profile['mail'], 'csrf_token' => $_SESSION['csrf_token']];
assert(request('POST', '/login', $loginForm + ['password' => 'ancien-secret'])[0] === 401);
assert(request('POST', '/login', $loginForm + ['password' => 'nouveau-secret'])[1]['Location'] === '/client/departs');
$db->prepare('DELETE FROM client WHERE id = ?')->execute([$profile['id']]);
$_SESSION = [];
