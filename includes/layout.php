<?php

function page_top(string $title, ?array $project = null): void
{
    global $account;
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> - Tandem</title>
        <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
    <header>
        <a href="index.php"><img src="assets/logo.png" alt="Tandem" height="36"></a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="index.php">My Projects</a>
            <span class="account">
                Signed in as <strong><?= e($account['name']) ?> @<?= e($account['username']) ?></strong>
                <?php if ($project): ?>
                    (<?= is_manager($project) ? 'Manager' : 'Member' ?>)
                <?php endif; ?>
            </span>
            <form class="inline" action="auth.php" method="post">
                <?= form_token() ?>
                <button name="action" value="logout">Log out</button>
            </form>
        <?php endif; ?>
    </header>
    <main class="<?= isset($account) ? 'site' : 'login' ?>">
        <?php if ($project): ?>
            <p><strong><?= e($project['name']) ?></strong></p>
            <nav aria-label="Project">
                <?php
                $currentPage = basename($_SERVER["SCRIPT_NAME"]);
                $links = [
                    'project.php' => 'Overview',
                    'planning.php' => 'Planning',
                    'tasks.php' => 'Tasks',
                    'deliverables.php' => 'Deliverables',
                    'budget.php' => 'Budget',
                    'reports.php' => 'Reports',
                ];
                foreach ($links as $file => $label): ?>
                    <a <?= $currentPage === $file ? 'aria-current="page"' : "" ?>
                       href="<?= e($file) ?>?id=<?= (int) $project['id'] ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <h1><?= e($title) ?></h1>
    <?php
}

function page_bottom(): void
{
    echo '</main></body></html>';
}
