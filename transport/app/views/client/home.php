<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/css/app.css">
    <title>My client account</title>
</head>
<body>
    <main>
        <h1>My client account</h1>
        <dl class="account-info">
            <dt>Name</dt>
            <dd><?= htmlspecialchars($client['nom'], ENT_QUOTES, 'UTF-8') ?></dd>
            <dt>Telephone number</dt>
            <dd><?= htmlspecialchars($client['tel'], ENT_QUOTES, 'UTF-8') ?></dd>
        </dl>
        <form method="post" action="/client/logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Log out</button>
        </form>
    </main>
</body>
</html>
