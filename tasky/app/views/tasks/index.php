<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="/css/app.css">
    <title>Tasks</title>
</head>
<body class="app-page">
    <div class="app-layout">
        <?php Flight::render('partials/sidebar'); ?>
        <main class="task-page">
            <h1>Tasks</h1>
            <?php if ($tasks): ?>
                <ul>
                    <?php foreach ($tasks as $task): ?>
                        <li><a href="/tasks/<?= htmlspecialchars($task['id'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($task['title'], ENT_QUOTES, 'UTF-8') ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="empty-state">Aucune tâche pour le moment.</p>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
