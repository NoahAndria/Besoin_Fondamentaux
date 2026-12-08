<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/css/app.css">
    <title>Client login</title>
</head>
<body>
    <main>
        <h1>Client login</h1>
        <?php if ($error !== ''): ?>
            <p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <form method="post" action="/login">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <label for="tel">Telephone number</label>
            <input id="tel" name="tel" type="tel" autocomplete="username" required value="<?= htmlspecialchars($tel, ENT_QUOTES, 'UTF-8') ?>">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required value="test">
            <button type="submit">Log in</button>
        </form>
        <a href="/backoffice/login">Backoffice login</a>
    </main>
</body>
</html>
