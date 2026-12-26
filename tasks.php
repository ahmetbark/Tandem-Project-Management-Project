<?php
require 'bootstrap.php';

$project = require_project($db);
$projectId = (int) $project['id'];
$manager = is_manager($project);
$userId = (int) $_SESSION['user_id'];
$statuses = ['todo' => 'To do', 'in_progress' => 'In progress', 'completed' => 'Completed'];
$error = '';

$members = project_members($db, $projectId);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();
    $action = $_POST['action'] ?? '';

    // Only the project manager can create and assign tasks.
    $taskId = (int) ($_POST['task_id'] ?? 0);
    if ($action === 'delete' && $manager) {
        $query = $db->prepare('DELETE FROM tasks WHERE id = ? AND project_id = ?
                               AND NOT EXISTS (SELECT 1 FROM deliverables WHERE task_id = tasks.id)');
        $query->execute([$taskId, $projectId]);
        if ($query->rowCount()) go('tasks.php?id=' . $projectId);
        $error = 'Cannot delete a missing task or a task with attached files.';
    } elseif (($action === 'create' || $action === 'edit') && $manager) {
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $assignee = filter_input(INPUT_POST, 'assignee_id', FILTER_VALIDATE_INT);
        $deadline = $_POST['deadline'] ?? '';

        if ($title === '' || strlen($title) > 150 || !isset($members[$assignee])
            || strlen($description) > 5000) {
            $error = 'Check the title, description and assigned member.';
        } elseif (!in_project_dates($deadline, $project)) {
            $error = 'Choose a deadline within the project dates.';
        } else {
            if ($action === 'edit') {
                $query = $db->prepare('UPDATE tasks SET title=?, description=?, assignee_id=?, deadline=? WHERE id=? AND project_id=?');
                $query->execute([$title, $description, $assignee, $deadline, $taskId, $projectId]);
            } else {
                $query = $db->prepare("INSERT INTO tasks (project_id, title, description, assignee_id, deadline)
                VALUES (?, ?, ?, ?, ?)");
                $query->execute([$projectId, $title, $description, $assignee, $deadline]);
            }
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
            if (($_POST['from'] ?? '') === 'board') {
                go('project.php?id=' . $projectId);
            }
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
$edit = null;
foreach ($tasks as $row) {
    if ($manager && $row['id'] == ($_GET['edit'] ?? 0)) $edit = $row;
}
$statusFilter = $_GET['status'] ?? '';
$memberFilter = $_GET['member'] ?? '';
page_top('Tasks', $project);
?>

<?php if ($error): ?>
    <p role="alert"><?= e($error) ?></p>
<?php endif; ?>

<?php if ($manager): ?>
    <h2><?= $edit ? 'Edit task' : 'New task' ?></h2>
    <form method="post">
        <?= form_token() ?>
        <input type="hidden" name="task_id" value="<?= $edit['id'] ?? 0 ?>">
        <label>Title <input value="<?= e($edit['title'] ?? '') ?>" name="title" maxlength="150" required></label>
        <label>Description <textarea name="description" maxlength="5000"><?= e($edit['description'] ?? '') ?></textarea></label>
        <label>Assign to
            <select name="assignee_id" required>
                <option value="">Choose a member</option>
                <?php foreach ($members as $id => $name): ?>
                    <option value="<?= (int) $id ?>" <?= ($edit['assignee_id'] ?? 0) == $id ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Deadline <input type="date" name="deadline" min="<?= $project['start_date'] ?>" max="<?= $project['deadline'] ?>" value="<?= $edit['deadline'] ?? '' ?>" required></label>
        <button name="action" value="<?= $edit ? 'edit' : 'create' ?>"><?= $edit ? 'Save changes' : 'Add task' ?></button>
        <?php if ($edit): ?><a href="?id=<?= $projectId ?>">Cancel</a><?php endif; ?>
    </form>
<?php endif; ?>

<section id="list">
<h2>Project tasks</h2>
<a href="?id=<?= $projectId ?>&amp;member=<?= $userId ?>#list">My tasks</a>
<a href="?id=<?= $projectId ?>#list">All tasks</a>
<label>Search task titles <input type="search" id="search"></label>
<form class="filters" method="get" action="#list">
    <input type="hidden" name="id" value="<?= $projectId ?>">
    <select name="status" aria-label="Status">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $key => $label): ?>
            <option value="<?= $key ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
    </select>
    <select name="member" aria-label="Member">
        <option value="">All members</option>
        <?php foreach ($members as $id => $name): ?>
            <option value="<?= $id ?>" <?= $memberFilter == $id ? 'selected' : '' ?>><?= e($name) ?></option>
        <?php endforeach; ?>
    </select>
    <button>Filter</button>
</form>
<table>
<tr><th>Task</th><th>Member</th><th>Deadline</th><th>Status</th><?php if ($manager): ?><th>Actions</th><?php endif; ?></tr>
<?php
$shown = 0;
foreach ($tasks as $task):
    if ($statusFilter && $task['status'] !== $statusFilter) continue;
    if ($memberFilter && $task['assignee_id'] != $memberFilter) continue;
    $shown++;
?>
<tr class="task">
    <td>
        <strong><?= e($task['title']) ?></strong>
        <?php if ($task['description'] !== ''): ?><p><?= e($task['description']) ?></p><?php endif; ?>
        <a href="deliverables.php?id=<?= $projectId ?>&amp;task=<?= $task['id'] ?>">Files</a>
    </td>
    <td><?= e($members[$task['assignee_id']] ?? 'Unassigned') ?></td>
    <td><?= $task['deadline'] ?>
        <?php if ($task['deadline'] < date('Y-m-d') && $task['status'] !== 'completed'): ?>
            <strong role="alert">Overdue</strong>
        <?php endif; ?>
    </td>
    <td>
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
            <p>Status: <?= e($statuses[$task['status']]) ?></p>
        <?php endif; ?>
    </td>
    <?php if ($manager): ?>
    <td>
        <a href="?id=<?= $projectId ?>&edit=<?= $task['id'] ?>">Edit</a>
        <form method="post" onsubmit="return confirm('Delete this task?')">
            <?= form_token() ?>
            <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
            <button class="danger" name="action" value="delete">Delete</button>
        </form>
    </td>
    <?php endif; ?>
</tr>
<?php endforeach; ?>
</table>
<p id="empty" <?= $shown ? 'hidden' : '' ?>><?= $tasks ? 'No matching tasks. Change the filters or search.' : 'No tasks yet. The manager can add the first task here.' ?></p>
<script src="jquery.min.js"></script>
<script>
$("#search").on("input", function () {
    let search = $(this).val().trim().toLowerCase();
    let matches = 0;

    $(".task").each(function () {
        let title = $(this).find("td:first strong").text().toLowerCase();
        let match = title.includes(search);
        $(this).toggle(match);
        if (match) matches++;
    });

    $("#empty").prop("hidden", matches > 0);
});
</script>
</section>
<?php page_bottom(); ?>
