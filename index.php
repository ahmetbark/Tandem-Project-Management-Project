<?php
require 'includes/bootstrap.php';

$userId = require_login();
$error = '';
$name = '';
$description = '';
$start = '';
$deadline = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $start = $_POST['start_date'] ?? '';
    $deadline = $_POST['deadline'] ?? '';

    if ($name === '' || strlen($name) > 150 || !valid_date($start) || !valid_date($deadline) || $deadline < $start) {
        $error = 'Enter a project name and a deadline on or after the start date.';
    } else {
        $db->beginTransaction();
        try {
            $query = $db->prepare('INSERT INTO projects (manager_id, name, description, start_date, deadline) VALUES (?, ?, ?, ?, ?)');
            $query->execute([$userId, $name, $description, $start, $deadline]);
            $projectId = (int) $db->lastInsertId();
            $query = $db->prepare('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)');
            $query->execute([$projectId, $userId]);
            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
        go('project.php?id=' . $projectId);
    }
}

$query = $db->prepare('SELECT p.id, p.name, p.start_date, p.deadline, p.manager_id
    FROM projects p JOIN project_members pm ON pm.project_id = p.id
    WHERE pm.user_id = ? ORDER BY p.deadline');
$query->execute([$userId]);
$projects = $query->fetchAll();
page_top('My Projects');
?>

<div class="projects-intro">
    <p>Manage your projects and collaborate with your team.</p>
</div>

<details class="new-project" <?= (!$projects || $error) ? 'open' : '' ?>>
    <summary>+ New project</summary>

    <div class="create-project-form">
        <h2>Create a new project</h2>
        <p>Start organizing your team's work in one place.</p>

        <?php if ($error): ?>
            <p role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <?= form_token() ?>

            <label>
                Project name
                <input name="name" maxlength="150"
                       placeholder="Enter project name"
                       value="<?= e($name) ?>" required>
            </label>

            <label>
                Description
                <textarea name="description" rows="3"
                          placeholder="What is this project about?"><?= e($description) ?></textarea>
            </label>

            <div class="project-dates">
                <label>
                    Start date
                    <input type="date" name="start_date"
                           value="<?= e($start) ?>" required>
                </label>

                <label>
                    Deadline
                    <input type="date" name="deadline"
                           value="<?= e($deadline) ?>" required>
                </label>
            </div>

            <button>Create project</button>
        </form>
    </div>
</details>

<?php if ($projects): ?>

    <p class="project-count"><?= count($projects) ?> projects</p>

    <div class="project-list">
        <?php foreach ($projects as $project): ?>

            <a class="project-item" href="project.php?id=<?= (int) $project['id'] ?>">

                <div class="project-info">
                    <h2><?= e($project['name']) ?></h2>

                    <p>
                        <?= date('d M Y', strtotime($project['start_date'])) ?>
                        &ndash;
                        <?= date('d M Y', strtotime($project['deadline'])) ?>
                    </p>
                </div>

                <?php if (is_manager($project)): ?>
                    <span class="project-role manager-role">Manager</span>
                <?php else: ?>
                    <span class="project-role member-role">Member</span>
                <?php endif; ?>

                <span class="project-arrow">&rsaquo;</span>

            </a>

        <?php endforeach; ?>
    </div>

<?php else: ?>

    <div class="projects-empty">
        <h2>No projects yet</h2>
        <p>Create your first project or ask a manager to add your username.</p>
    </div>

<?php endif; ?>

<?php page_bottom(); ?>
