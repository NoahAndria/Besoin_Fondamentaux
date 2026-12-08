<?php

// Runs from smoke.php against its isolated, seeded database.
$savedSession = $_SESSION;
assert(request('GET', '/client/departs?categorie=2&circuit=1')[1]['Location'] === '/login');
$_SESSION = ['client' => ['id' => 1]];
$cases = [
    [[], [3, 4, 1, 2]],
    [['categorie' => '2'], [1, 2]],
    [['circuit' => '1'], [1]],
    [['categorie' => '2', 'circuit' => '1'], [1]],
    [['categorie' => '1', 'circuit' => '1'], []],
    [['circuit' => '999'], []],
    [['recherche' => 'toyota'], [3]],
    [['recherche' => 'BUS-DEMO-03'], [4]],
    [['recherche' => 'Majunga'], [1, 2]],
    [['recherche' => '%'], []],
    [['recherche' => '_'], []],
    [['recherche' => "' OR 1=1 --"], []],
    [['tri' => 'date_desc'], [2, 1, 4, 3]],
    [['tri' => 'prix'], [4, 3, 1, 2]],
    [['tri' => 'prix_desc'], [1, 2, 3, 4]],
];
foreach ($cases as [$query, $expected]) {
    [$status, $headers, $body] = request('GET', '/client/departs?' . http_build_query($query));
    assert($status === 200 && $headers['Cache-Control'] === 'no-store');
    preg_match_all('~class="departure-card" href="/client/departs/([0-9]+)"~', $body, $cards);
    assert(array_map('intval', $cards[1]) === $expected, json_encode($query));
    if (!$expected) {
        assert(strpos($body, 'Aucun départ ne correspond à votre recherche ou à vos filtres.') !== false);
        assert(strpos($body, '>Réinitialiser</a>') !== false);
    }
}
$url = '/client/departs?categorie=2&circuit=1&recherche=Majunga&tri=prix_desc';
foreach ([1, 2] as $reload) {
    [$status, , $body] = request('GET', $url);
    assert($status === 200 && strpos($body, 'method="get" action="/client/departs"') !== false);
    assert(strpos($body, 'value="2" selected>Premium') !== false);
    assert(strpos($body, 'value="1" selected>Tana → Majunga') !== false);
    assert(strpos($body, 'value="Majunga"') !== false);
    assert(strpos($body, 'value="prix_desc" selected>') !== false);
    assert(strpos($body, 'href="/client/departs/1"') !== false);
    assert(strpos($body, 'href="/client/departs/2"') === false);
}
foreach (['categorie[]=2', 'categorie=0', 'categorie=-1', 'categorie=1.5', 'categorie=abc',
    'categorie=999999999999999999999999', 'circuit[]=1', 'circuit=0', 'circuit=abc',
    'tri[]=date', 'tri=invalid', 'tri=prix%3BDROP+TABLE+circuit', 'recherche[]=bad',
    'recherche=' . str_repeat('a', 201), 'recherche=bad%00text', 'recherche=bad%FFtext'] as $query) {
    assert(request('GET', '/client/departs?' . $query)[0] === 400, $query);
}
$body = request('GET', '/client/departs?' . http_build_query(['recherche' => '"><script>alert(1)</script>']))[2];
assert(strpos($body, '&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;') !== false);
assert(strpos($body, '<script>') === false);
$db->beginTransaction();
$db->exec("UPDATE circuit_vehicule SET depart = datetime('now', '+3 hours', '-1 day')");
assert(strpos(request('GET', '/client/departs')[2], 'Aucun départ n’est prévu pour le moment.') !== false);
$db->rollBack();
$_SESSION = $savedSession;
