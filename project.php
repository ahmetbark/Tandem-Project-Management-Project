<?php
require 'bootstrap.php';

$project = require_project($db);
$projectId = (int) $project['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();
    if (!is_manager($project)) {
        http_response_code(403);
        exit('Only the project manager can add members.');
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $query = $db->prepare('SELECT id FROM users WHERE email = ?');
    $query->execute([$email]);
    $memberId = $query->fetchColumn();

    if ($memberId === false) {
        $error = 'No registered user found with this email.';
    } else {
        $query = $db->prepare('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE user_id = user_id');
        $query->execute([$projectId, $memberId]);
        go('project.php?id=' . $projectId);
    }
}

$query = $db->prepare('SELECT u.name FROM project_members pm
    JOIN users u ON u.id = pm.user_id WHERE pm.project_id = ? ORDER BY u.name');
$query->execute([$projectId]);
$members = $query->fetchAll();
page_top('Project overview', $project);
?>
<p><?= e($project['description']) ?></p>
<dl>
    <dt>Manager</dt><dd><?= e($project['manager_name']) ?></dd>
    <dt>Start date</dt><dd><?= e($project['start_date']) ?></dd>
    <dt>Deadline</dt><dd><?= e($project['deadline']) ?></dd>
</dl>
<?php require 'summary.php'; ?>
<section>
    <h2>Upcoming tasks</h2>
    <?php if (!$next): ?><p>No upcoming tasks.</p><?php endif; ?>
    <?php foreach ($next as $item): ?>
        <p><?= $item['deadline'] ?> · <?= e($item['title']) ?></p>
    <?php endforeach; ?>
    <a href="tasks.php?id=<?= $projectId ?>">All tasks</a>
</section>
<section>
    <h2>Team members</h2>
    <ul>
        <?php foreach ($members as $member): ?>
            <li><?= e($member['name']) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php if (is_manager($project)): ?>
        <?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
        <form method="post">
            <?= form_token() ?>
            <label>Registered user's email <input name="email" type="email" maxlength="150" required></label>
            <button>Add member</button>
        </form>
    <?php endif; ?>
</section>
<?php page_bottom(); ?>
