<?php
declare(strict_types=1);

use Cms\Ai;
use Cms\Http;

$e = Http::escape(...);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editorial desk · Bassoon CMS</title>
    <link rel="stylesheet" href="/site.css">
</head>
<body>
<header class="bar"><a href="/admin">Bassoon CMS</a><a href="/">View site</a></header>
<main>
<?php if (!empty($data['error'])): ?>
    <p role="alert" class="error"><?= $e($data['error']) ?></p>
<?php endif ?>
<?php if ($view === 'login'): ?>
    <h1>Sign in</h1>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $e($data['csrf']) ?>">
        <label>Email <input type="email" name="email" autocomplete="username" required></label>
        <label>Password <input type="password" name="password" autocomplete="current-password" required></label>
        <button>Sign in</button>
    </form>
<?php elseif ($view === 'dashboard'): ?>
    <h1>Pages</h1>
    <p><a class="button" href="/admin/edit">New page</a></p>
    <?php if (!$data['pages']): ?><p>No pages yet.</p><?php endif ?>
    <ul class="entries">
    <?php foreach ($data['pages'] as $page): ?>
        <li><a href="/admin/edit?id=<?= (int) $page['id'] ?>"><?= $e($page['title']) ?></a>
            <span><?= $page['published'] ? 'Published' : 'Draft' ?></span></li>
    <?php endforeach ?>
    </ul>
    <form method="post" action="/admin/logout">
        <input type="hidden" name="csrf" value="<?= $e($data['csrf']) ?>">
        <button>Sign out</button>
    </form>
<?php else: ?>
    <a href="/admin">All pages</a>
    <h1><?= $data['id'] ? 'Edit page' : 'New page' ?></h1>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= $e($data['csrf']) ?>">
        <label>Title <input name="title" maxlength="200" value="<?= $e($data['page']['title']) ?>" required></label>
        <label>URL slug <input name="slug" maxlength="100" value="<?= $e($data['page']['slug']) ?>" required></label>
        <label>Body <textarea name="body" rows="12" maxlength="60000"><?= $e($data['page']['body']) ?></textarea></label>
        <label class="check"><input type="checkbox" name="published" value="1" <?= $data['page']['published'] ? 'checked' : '' ?>> Published</label>
        <button name="action" value="save">Save page</button>
        <?php if (Ai::enabled()): ?>
            <fieldset>
                <legend>AI draft</legend>
                <label>Brief <textarea name="brief" maxlength="2000" rows="3"></textarea></label>
                <p>The brief is sent to OpenAI. A successful request replaces the body in this editor. Review it before saving.</p>
                <button name="action" value="ai" formnovalidate>Generate draft</button>
            </fieldset>
        <?php endif ?>
    </form>
<?php endif ?>
</main>
</body>
</html>
