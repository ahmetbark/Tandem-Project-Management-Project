<?php
require 'bootstrap.php';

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

    $dateIsValid = static function (string $date): bool {
        if (!preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $date)) {
            return false;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        return checkdate($month, $day, $year);
    };
    if ($name === '' || strlen($name) > 150 || !$dateIsValid($start) || !$dateIsValid($deadline) || $deadline < $start) {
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

$query = $db->prepare('SELECT p.id, p.name, p.deadline
    FROM projects p JOIN project_members pm ON pm.project_id = p.id
    WHERE pm.user_id = ? ORDER BY p.deadline');
$query->execute([$userId]);
$projects = $query->fetchAll();
page_top('My Projects');
?>
<?php if ($projects): ?>
    <ul>
        <?php foreach ($projects as $project): ?>
            <li><a href="project.php?id=<?= (int) $project['id'] ?>"><?= e($project['name']) ?></a> · <?= e($project['deadline']) ?></li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <p>You have no projects yet.</p>
<?php endif; ?>
<section>
    <h2>New project</h2>
    <?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post">
        <?= form_token() ?>
        <label>Name <input name="name" maxlength="150" value="<?= e($name) ?>" required></label>
        <label>Description <textarea name="description" rows="3"><?= e($description) ?></textarea></label>
        <label>Start date <input type="date" name="start_date" value="<?= e($start) ?>" required></label>
        <label>Deadline <input type="date" name="deadline" value="<?= e($deadline) ?>" required></label>
        <button>Create project</button>
    </form>
</section>
<?php page_bottom(); ?>
