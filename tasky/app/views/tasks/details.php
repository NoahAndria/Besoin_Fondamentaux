<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/css/app.css">
    <title><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php Flight::render('partials/sidebar'); ?>
        <main class="task-page">
            <a href="/tasks">All tasks</a>
            <h1><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></h1>
            <?php if ($details): ?>
                <ol>
                    <?php foreach ($details as $detail): ?>
                        <li><?= htmlspecialchars($detail['description'], ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <p class="empty-state">Aucun détail pour cette tâche pour le moment.</p>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
