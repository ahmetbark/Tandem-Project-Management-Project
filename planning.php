<?php
require 'bootstrap.php';

$project = require_project($db);
$projectId = (int) $project['id'];
$manager = is_manager($project);
$choices = ['pending' => 'Pending', 'completed' => 'Completed'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();

    if (!$manager) {
        http_response_code(403);
        exit('Only the project manager can make changes.');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'edit_project') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $deadline = $_POST['deadline'] ?? '';

        // Check existing deadlines before changing the project dates.
        $query = $db->prepare('SELECT deadline FROM tasks WHERE project_id = ?
            UNION ALL SELECT target_date FROM milestones WHERE project_id = ?');
        $query->execute([$projectId, $projectId]);
        $dates = $query->fetchAll(PDO::FETCH_COLUMN);

        if (
            $name === '' ||
            strlen($name) > 150 ||
            !valid_date($startDate) ||
            !valid_date($deadline) ||
            $deadline < $startDate
        ) {
            $error = 'Enter a project name and an end date on or after the start date.';
        } elseif ($dates && (min($dates) < $startDate || max($dates) > $deadline)) {
            $error = 'Project dates must include all task deadlines and milestones.';
        } else {
            $query = $db->prepare(
                'UPDATE projects
                 SET name = ?, description = ?, start_date = ?, deadline = ?
                 WHERE id = ?'
            );
            $query->execute([$name, $description, $startDate, $deadline, $projectId]);

            go('planning.php?id=' . $projectId);
        }
    } elseif ($action === 'add_milestone') {
        $title = trim($_POST['title'] ?? '');
        $targetDate = $_POST['target_date'] ?? '';

        if (
            $title === '' ||
            strlen($title) > 150 ||
            !in_project_dates($targetDate, $project)
        ) {
            $error = 'Enter a milestone name and a date within the project dates.';
        } else {
            $query = $db->prepare(
                'INSERT INTO milestones
                 (project_id, title, target_date, status)
                 VALUES (?, ?, ?, ?)'
            );
            $query->execute([$projectId, $title, $targetDate, 'pending']);

            go('planning.php?id=' . $projectId);
        }
    } elseif ($action === 'update_milestone') {
        $milestoneId = filter_input(INPUT_POST, 'milestone_id', FILTER_VALIDATE_INT);

        $status = $_POST['status'] ?? '';

        if (!$milestoneId || !is_string($status) || !isset($choices[$status])) {
            $error = 'Invalid milestone information.';
        } else {
            $query = $db->prepare(
                'UPDATE milestones
                 SET status = ?
                 WHERE id = ? AND project_id = ?'
            );
            $query->execute([$status, $milestoneId, $projectId]);

            go('planning.php?id=' . $projectId);
        }
    }
}

$query = $db->prepare(
    'SELECT * FROM milestones
     WHERE project_id = ?
     ORDER BY target_date ASC'
);

$query->execute([$projectId]);
$milestones = $query->fetchAll();

page_top('Planning', $project);
?>
<?php if ($error): ?>
    <p role="alert"><?= e($error) ?></p>
<?php endif; ?>

<section>
    <h2>Project details</h2>
    <?php if (!$manager): ?>
    <p><strong>Project name:</strong> <?= e($project['name']) ?></p>
    <p><strong>Description:</strong> <?= e($project['description']) ?></p>
    <p><strong>Start date:</strong> <?= e($project['start_date']) ?></p>
    <p><strong>Deadline:</strong> <?= e($project['deadline']) ?></p>
    <?php else: ?>
        <form method="post">
            <?= form_token() ?>
            <input type="hidden" name="action" value="edit_project">
            <label>
                Project name
                <input type="text" name="name" maxlength="150" value="<?= e($project['name']) ?>" required>
            </label>
            <label>
                Description
                <textarea name="description" rows="3"><?= e($project['description']) ?></textarea>
            </label>
            <label>
                Start date
                <input type="date" name="start_date" value="<?= e($project['start_date']) ?>" required>
            </label>
            <label>
                Deadline
                <input type="date" name="deadline" value="<?= e($project['deadline']) ?>" required>
            </label>
            <button>Save changes</button>
        </form>
    <?php endif; ?>
</section>

<section>
    <h2>Milestones</h2>
    <?php if ($manager): ?>
        <form method="post">
            <?= form_token() ?>
            <input type="hidden" name="action" value="add_milestone">
            <label>
                Milestone name
                <input type="text" name="title" maxlength="150" required>
            </label>
            <label>
                Target date
                <input type="date" name="target_date" min="<?= $project['start_date'] ?>" max="<?= $project['deadline'] ?>" required>
            </label>
            <button>Add milestone</button>
        </form>
    <?php endif; ?>
    <?php if ($milestones): ?>
        <table>
            <tr>
                <th>Milestone</th>
                <th>Target date</th>
                <th>Status</th>
            </tr>
            <?php foreach ($milestones as $milestone): ?>
                <tr>
                    <td><?= e($milestone['title']) ?></td>
                    <td><?= e($milestone['target_date']) ?></td>
                    <td>
                        <?php if ($manager): ?>
                            <form method="post">
                                <?= form_token() ?>
                                <input type="hidden" name="action" value="update_milestone">
                                <input type="hidden" name="milestone_id" value="<?= (int) $milestone['id'] ?>">
                                <select name="status" aria-label="Status for <?= e($milestone['title']) ?>">
                                    <?php foreach ($choices as $value => $label): ?>
                                        <option value="<?= $value ?>" <?= $milestone['status'] === $value ? 'selected' : '' ?>>
                                            <?= $label ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button>Update</button>
                            </form>
                        <?php else: ?>
                            <?= $choices[$milestone['status']] ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php else: ?>
        <p>No milestones yet.</p>
    <?php endif; ?>
</section>
<?php page_bottom(); ?>
