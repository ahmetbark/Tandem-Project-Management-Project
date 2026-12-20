<?php
require 'bootstrap.php';

$project = require_project($db);
$projectId = (int) $project['id'];
$manager = is_manager($project);
$userId = (int) $_SESSION['user_id'];
$statuses = ['todo' => 'To do', 'in_progress' => 'In progress', 'completed' => 'Completed'];
$error = '';

$query = $db->prepare('SELECT u.id, u.name FROM users u
    JOIN project_members m ON m.user_id = u.id
    WHERE m.project_id = ? ORDER BY u.name');
$query->execute([$projectId]);
$members = $query->fetchAll(PDO::FETCH_KEY_PAIR);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();
    $action = $_POST['action'] ?? '';

    // Only the project manager can create and assign tasks.
    if ($action === 'create' && $manager) {
        $title = trim($_POST['title'] ?? '');
        $assignee = filter_input(INPUT_POST, 'assignee_id', FILTER_VALIDATE_INT);
        $deadline = $_POST['deadline'] ?? '';
        $date = DateTime::createFromFormat('Y-m-d', $deadline);

        if ($title === '' || strlen($title) > 150 || !isset($members[$assignee])
            || !$date || $date->format('Y-m-d') !== $deadline || $deadline < '1000-01-01') {
            $error = 'Enter a valid title, project member and deadline.';
        } else {
            $query = $db->prepare("INSERT INTO tasks (project_id, title, description, assignee_id, deadline)
                VALUES (?, ?, '', ?, ?)");
            $query->execute([$projectId, $title, $assignee, $deadline]);
            go('tasks.php?id=' . $projectId);
        }
    } elseif ($action === 'update') {
        $taskId = filter_input(INPUT_POST, 'task_id', FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';

        if (!$taskId || !isset($statuses[$status])) {
            $error = 'Invalid task or status.';
        } else {
            // Members can only update their own tasks.
            $query = $db->prepare('UPDATE tasks SET status = ?
                WHERE id = ? AND project_id = ? AND (assignee_id = ? OR ? = 1)');
            $query->execute([$status, $taskId, $projectId, $userId, (int) $manager]);
            go('tasks.php?id=' . $projectId);
        }
    } else {
        http_response_code(403);
        exit('Action not allowed.');
    }
}

$query = $db->prepare('SELECT * FROM tasks WHERE project_id = ? ORDER BY deadline, id');
$query->execute([$projectId]);
$tasks = $query->fetchAll();
page_top('Tasks', $project);
?>

<?php if ($error): ?>
    <p role="alert"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($manager): ?>
    <h2>New task</h2>
    <form method="post">
        <?= form_token() ?>
        <label>Title <input name="title" maxlength="150" required></label>
        <label>Assign to
            <select name="assignee_id" required>
                <option value="">Choose a member</option>
                <?php foreach ($members as $id => $name): ?>
                    <option value="<?= (int) $id ?>"><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Deadline <input type="date" name="deadline" required></label>
        <button name="action" value="create">Add task</button>
    </form>
<?php endif; ?>

<h2>Project tasks</h2>
<?php if (!$tasks): ?>
    <p>No tasks yet.</p>
<?php endif; ?>

<?php foreach ($tasks as $task): ?>
    <section>
        <h3><?= e($task['title']) ?></h3>
        <p><?= e($members[$task['assignee_id']] ?? 'Unassigned') ?> · Due <?= e($task['deadline']) ?></p>
        <?php if ($manager || (int) $task['assignee_id'] === $userId): ?>
            <form method="post">
                <?= form_token() ?>
                <input type="hidden" name="task_id" value="<?= (int) $task['id'] ?>">
                <label>Status
                    <select name="status">
                        <?php foreach ($statuses as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $task['status'] === $value ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button name="action" value="update">Update status</button>
            </form>
        <?php else: ?>
            <p>Status · <?= e($statuses[$task['status']]) ?></p>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
<?php page_bottom(); ?>
