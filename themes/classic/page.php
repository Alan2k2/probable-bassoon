<?php
declare(strict_types=1);

$e = \Cms\Http::escape(...);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($data['page']['title']) ?> · <?= $e($data['site']) ?></title>
    <?php if (isset($bootstrap)): ?><link rel="stylesheet" href="/bootstrap.min.css"><?php endif ?>
    <link rel="stylesheet" href="/site.css">
</head>
<body>
<header class="bar"><a href="/"><?= $e($data['site']) ?></a></header>
<main class="container">
    <article>
        <h1><?= $e($data['page']['title']) ?></h1>
        <div class="body"><?= $e($data['page']['body']) ?></div>
    </article>
</main>
</body>
</html>
