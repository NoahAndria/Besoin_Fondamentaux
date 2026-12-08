<?php
$pageTitle = 'Connexion client';
$activePage = 'login';
require __DIR__ . '/../partials/client-header.php';
require __DIR__ . '/../partials/client-field-errors.php';
?>
<main class="shell auth-page">
    <section class="panel auth-panel">
        <h1>Connexion client</h1>
        <form class="client-form" method="post" action="/login">
            <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION['csrf_token']) ?>">
            <label for="tel">Numéro de téléphone</label>
            <input id="tel" name="tel" type="tel" autocomplete="username" maxlength="40" pattern="\+?[0-9 .\(\)\-]*[0-9][0-9 .\(\)\-]*" required value="<?= $escape($tel) ?>" <?= $invalidField('tel') ?>>
            <?php $fieldError('tel'); ?>
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required <?= $invalidField('password') ?>>
            <?php $fieldError('password'); ?>
            <button class="button button-primary" type="submit">Se connecter <span aria-hidden="true">→</span></button>
        </form>
        <p class="auth-link">Première visite ? <a href="/inscription">Créer un compte</a></p>
    </section>
    <a class="backoffice-link" href="/backoffice/login">Accès au back-office</a>
</main>
</body>
</html>
