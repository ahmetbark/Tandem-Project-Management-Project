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

$query = $db->prepare('SELECT u.id, u.name FROM project_members pm
    JOIN users u ON u.id = pm.user_id WHERE pm.project_id = ? ORDER BY u.name');
$query->execute([$projectId]);
$members = $query->fetchAll(PDO::FETCH_KEY_PAIR);
$manager = is_manager($project);
$statuses = ['todo' => 'To do', 'in_progress' => 'In progress', 'completed' => 'Done'];
page_top('Project overview', $project);
?>
<div class="board-summary">
    <?php require 'summary.php'; ?>
</div>
<div class="board-heading">
    <h2>Task board</h2>
    <a href="tasks.php?id=<?= $projectId ?>"><?= $manager ? 'Manage tasks' : 'All tasks' ?></a>
</div>
<div class="board">
    <?php foreach ($statuses as $status => $label): ?>
        <div class="lane">
            <h3><?= $label ?> (<?= $counts[$status] ?>)</h3>
            <?php if (!$counts[$status]): ?><p>No tasks</p><?php endif; ?>

            <?php foreach ($columns[$status] as $task): ?>
                <article>
                    <h4><?= e($task['title']) ?></h4>
                    <p><?= e($members[$task['assignee_id']] ?? 'Unassigned') ?></p>
                    <time datetime="<?= $task['deadline'] ?>">
                        <?php if ($status !== 'completed' && $task['deadline'] < $today): ?>
                            <strong>Overdue</strong>
                        <?php endif; ?>
                        Due <?= date('d M Y', strtotime($task['deadline'])) ?>
                    </time>
                    <?php if ($manager || $task['assignee_id'] == $_SESSION['user_id']): ?>
                        <form method="post" action="tasks.php?id=<?= $projectId ?>">
                            <?= form_token() ?>
                            <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
                            <input type="hidden" name="from" value="board">
                            <select name="status" aria-label="Status for <?= e($task['title']) ?>">
                                <?php foreach ($statuses as $value => $name): ?>
                                    <option value="<?= $value ?>" <?= $value === $status ? 'selected' : '' ?>><?= $name ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button name="action" value="update">Move</button>
                        </form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
<details>
    <summary>Project details</summary>
    <p><?= e($project['description']) ?></p>
    <dl>
        <dt>Manager</dt><dd><?= e($project['manager_name']) ?></dd>
        <dt>Start date</dt><dd><?= e($project['start_date']) ?></dd>
        <dt>Deadline</dt><dd><?= e($project['deadline']) ?></dd>
    </dl>
</details>
<section>
    <h2>Team members</h2>
    <ul class="members">
        <?php foreach ($members as $id => $name): ?>
            <li>
                <?= e($name) ?>
                <?php if ($id == $_SESSION['user_id']): ?> (You)<?php endif; ?>
                <?php if ($id == $project['manager_id']): ?> <strong>Manager</strong><?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($manager): ?>
        <?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
        <form method="post">
            <?= form_token() ?>
            <label>Registered user's email <input name="email" type="email" maxlength="150" required></label>
            <button>Add member</button>
        </form>
    <?php endif; ?>
</section>
<?php page_bottom(); ?>
