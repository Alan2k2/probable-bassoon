<?php
declare(strict_types=1);

$e = \Cms\Http::escape(...);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($data['site']) ?></title>
    <?php if (isset($bootstrap)): ?><link rel="stylesheet" href="/bootstrap.min.css"><?php endif ?>
    <link rel="stylesheet" href="/site.css">
</head>
<body>
<header class="bar"><a href="/"><?= $e($data['site']) ?></a></header>
<main class="container">
    <h1><?= $e($data['site']) ?></h1>
    <?php if (!$data['pages']): ?><p>There are no published pages yet.</p><?php endif ?>
    <ul class="entries list-group list-group-flush">
    <?php foreach ($data['pages'] as $page): ?>
        <li class="list-group-item"><a href="/p/<?= $e($page['slug']) ?>"><?= $e($page['title']) ?></a></li>
    <?php endforeach ?>
    </ul>
</main>
</body>
</html>
