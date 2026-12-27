<?php
require 'bootstrap.php';

$project = require_project($db);
$projectId = (int) $project['id'];
$error = '';

$manager = is_manager($project);
$members = project_members($db, $projectId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();
    if (!$manager) {
        http_response_code(403);
        exit('Only the project manager can manage this project.');
    }

    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $username = strtolower(ltrim(trim($_POST['username'] ?? ''), '@'));
        $query = $db->prepare('SELECT id FROM users WHERE username = ?');
        $query->execute([$username]);
        $id = $query->fetchColumn();
        if (!$id) {
            $error = 'No account found. Ask the user to register first.';
        } elseif (isset($members[$id])) {
            $error = 'This user is already a member.';
        } else {
            $query = $db->prepare('INSERT INTO project_members (project_id, user_id) VALUES (?, ?)');
            $query->execute([$projectId, $id]);
            go('project.php?id=' . $projectId . '#team');
        }
    } elseif ($action === 'remove') {
        $id = (int) ($_POST['member_id'] ?? 0);
        $query = $db->prepare('SELECT COUNT(*) FROM tasks WHERE project_id = ? AND assignee_id = ?');
        $query->execute([$projectId, $id]);
        if (!isset($members[$id]) || $id === (int) $project['manager_id']) {
            $error = 'Select a member other than the manager.';
        } elseif ($query->fetchColumn()) {
            $error = 'Reassign all tasks before removing this member.';
        } else {
            $query = $db->prepare('DELETE FROM project_members WHERE project_id = ? AND user_id = ?');
            $query->execute([$projectId, $id]);
            go('project.php?id=' . $projectId . '#team');
        }
    } elseif ($action === 'delete_project') {
        if (!isset($_POST['confirm_name']) || $_POST['confirm_name'] !== $project['name']) {
            $error = 'Project name did not match. Nothing was deleted.';
        } else {
            // Remove submissions before deleting their tasks.
            $db->beginTransaction();
            $query = $db->prepare('SELECT d.file_path FROM deliverables d
                JOIN tasks t ON t.id = d.task_id WHERE t.project_id = ? FOR UPDATE');
            $query->execute([$projectId]);
            $files = $query->fetchAll(PDO::FETCH_COLUMN);
            $query = $db->prepare('DELETE d FROM deliverables d JOIN tasks t ON t.id = d.task_id WHERE t.project_id = ?');
            $query->execute([$projectId]);
            $query = $db->prepare('DELETE FROM tasks WHERE project_id = ?');
            $query->execute([$projectId]);
            $query = $db->prepare('DELETE FROM projects WHERE id = ? AND manager_id = ?');
            $query->execute([$projectId, $_SESSION['user_id']]);
            $db->commit();

            foreach ($files as $file) {
                $path = __DIR__ . '/uploads/deliverables/' . basename($file);
                if (is_file($path)) unlink($path);
            }
            go('index.php');
        }
    }
}

require 'summary.php';

$query = $db->prepare("
    SELECT title, deadline AS due_date, 'Task' AS type
    FROM tasks
    WHERE project_id = ? AND status != 'completed' AND deadline >= CURDATE()
    UNION ALL
    SELECT title, target_date, 'Milestone'
    FROM milestones
    WHERE project_id = ? AND status = 'pending' AND target_date >= CURDATE()
    ORDER BY due_date, title
    LIMIT 5
");
$query->execute([$projectId, $projectId]);
$upcoming = $query->fetchAll();
page_top('Project overview', $project);
?>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<div class="board-summary">
    <strong><?= $done ?> of <?= $total ?> tasks completed (<?= $percent ?>%)</strong>
    <span><?= $overdue ?> overdue</span>
    <?php if ($remaining < 0): ?>
        <strong role="alert">Budget exceeded by <?= number_format(-$remaining, 2) ?> TRY</strong>
    <?php else: ?>
        <span>Remaining budget: <?= number_format($remaining, 2) ?> TRY</span>
    <?php endif; ?>
</div>
<div class="board-heading">
    <h2>Task board</h2>
    <a href="tasks.php?id=<?= $projectId ?>"><?= $manager ? 'Manage tasks' : 'All tasks' ?></a>
</div>
<div class="board">
    <?php foreach ($statuses as $status => $label): ?>
        <div class="lane">
            <h3><?= $label ?> (<?= count($columns[$status]) ?>)</h3>
            <?php if (empty($columns[$status])): ?><p>No tasks</p><?php endif; ?>

            <?php foreach ($columns[$status] as $task): ?>
                <article>
                    <h4><?= e($task['title']) ?></h4>
                    <p><?= e($members[$task['assignee_id']] ?? 'Unassigned') ?></p>
                    <a href="deliverables.php?id=<?= $projectId ?>&amp;task=<?= $task['id'] ?>">Files</a>
                    <time datetime="<?= $task['deadline'] ?>">
                        <?php if (is_overdue($task)): ?>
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
<section>
    <h2>Upcoming deadlines</h2>
    <?php if ($upcoming): ?>
        <table>
            <tr><th>Name</th><th>Type</th><th>Deadline</th></tr>
            <?php foreach ($upcoming as $item): ?>
                <tr>
                    <td><?= e($item['title']) ?></td>
                    <td><?= e($item['type']) ?></td>
                    <td><?= e($item['due_date']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No upcoming deadlines.</p>
    <?php endif; ?>
</section>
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
    <h2 id="team">Team members</h2>
    <ul class="members">
        <?php foreach ($members as $id => $name): ?>
            <li>
                <?= e($name) ?>
                <?php if ($id == $_SESSION['user_id']): ?> (You)<?php endif; ?>
                <?php if ($id == $project['manager_id']): ?> <strong>Manager</strong><?php endif; ?>
                <?php if ($manager && $id != $project['manager_id']): ?>
                    <form class="inline" method="post" onsubmit="return confirm('Remove this member from the project?')">
                        <?= form_token() ?>
                        <input type="hidden" name="member_id" value="<?= $id ?>">
                        <button name="action" value="remove">Remove</button>
                    </form>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($manager): ?>
        <form method="post">
            <?= form_token() ?>
            <label>Username <input name="username" maxlength="31" required></label>
            <button name="action" value="add">Add member</button>
        </form>
    <?php endif; ?>
</section>
<?php if ($manager): ?>
<details>
    <summary>Delete project</summary>
    <p>This permanently deletes the project, its tasks, files, milestones and expenses for everyone.</p>
    <form method="post">
        <?= form_token() ?>
        <label>Type <?= e($project['name']) ?> to confirm <input name="confirm_name" autocomplete="off" required></label>
        <button name="action" value="delete_project">Delete project</button>
    </form>
</details>
<?php endif; ?>
<?php page_bottom(); ?>
