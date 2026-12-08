<?php
$pageTitle = 'Prochains départs';
$activePage = 'departs';
require __DIR__ . '/../partials/client-header.php';
?>
<main class="shell content-page">
    <h1>Prochains départs</h1>
    <?php if (!$departs): ?>
        <p class="empty-state">Aucun départ n’est prévu pour le moment.</p>
    <?php else: ?>
        <ul class="departure-grid">
            <?php foreach ($departs as $depart): ?>
                <li>
                    <a class="departure-card" href="/client/departs/<?= $escape($depart['id']) ?>">
                        <div class="card-top">
                            <span class="category"><?= $escape($depart['categorie']) ?></span>
                            <span class="card-arrow" aria-hidden="true">↗</span>
                        </div>
                        <h2><?= $escape($depart['circuit']) ?></h2>
                        <time datetime="<?= $escape(str_replace(' ', 'T', $depart['depart'])) ?>+03:00"><?= $escape($date($depart['depart'])) ?></time>
                        <div class="card-bottom">
                            <span><?= $escape($availability($depart)) ?></span>
                            <strong><?= $escape($price($depart['prix_ar'])) ?></strong>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
</body>
</html>
