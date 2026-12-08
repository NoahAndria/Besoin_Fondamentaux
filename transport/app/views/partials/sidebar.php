<aside class="sidebar">
    <p><strong>Task manager</strong></p>
    <nav aria-label="Main navigation">
        <a href="/">My account</a>
        <a href="/tasks">Tasks</a>
        <a href="/backoffice/circuits/create">Créer un circuit</a>
        <a href="/backoffice/circuits">Circuits</a>
        <a href="/backoffice/vehicules/create">Créer un véhicule</a>
        <a href="/backoffice/vehicules">Véhicules</a>
        <a href="/backoffice/clients">Clients</a>
        <a href="/backoffice/reservations">Réservations</a>
        <a href="/backoffice/suppressions">Récemment supprimés</a>
        <?php if ($_SESSION['user']['role'] === 'ADMIN'): ?>
            <a href="/admin/users">Users</a>
        <?php endif; ?>
    </nav>
    <form method="post" action="/logout">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit">Log out</button>
    </form>
</aside>
