<?php
require 'bootstrap.php';

$project = require_project($db);
$projectId = (int) $project['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();

    if (!is_manager($project)) {
        http_response_code(403);
        exit('Only the project manager can make changes.');
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'edit_project') {

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $deadline = $_POST['deadline'] ?? '';

        // A shorter project must still include every existing task and milestone.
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

            $query->execute([
                $name,
                $description,
                $startDate,
                $deadline,
                $projectId
            ]);

            go('planning.php?id=' . $projectId);
        }
    }

    elseif ($action === 'add_milestone') {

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

            $query->execute([
                $projectId,
                $title,
                $targetDate,
                'pending'
            ]);

            go('planning.php?id=' . $projectId);
        }
    }

    elseif ($action === 'update_milestone') {

        $milestoneId = filter_var(
            $_POST['milestone_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $status = $_POST['status'] ?? '';

        if (
            !$milestoneId ||
            !in_array($status, ['pending', 'completed'], true)
        ) {
            $error = 'Invalid milestone information.';
        } else {
            $query = $db->prepare(
                'UPDATE milestones
                 SET status = ?
                 WHERE id = ? AND project_id = ?'
            );

            $query->execute([
                $status,
                $milestoneId,
                $projectId
            ]);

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

page_top('Planning and Milestones', $project);
?>

<?php if ($error): ?>
    <p role="alert"><?= e($error) ?></p>
<?php endif; ?>

<section>
    <h2>Project Details</h2>

    <p><strong>Project Name:</strong> <?= e($project['name']) ?></p>

    <p><strong>Description:</strong> <?= e($project['description']) ?></p>

    <p><strong>Start Date:</strong> <?= e($project['start_date']) ?></p>

    <p><strong>Deadline:</strong> <?= e($project['deadline']) ?></p>

    <?php if (is_manager($project)): ?>

        <h3>Edit Project Details</h3>

        <form method="post">
            <?= form_token() ?>

            <input type="hidden" name="action" value="edit_project">

            <label>
                Project Name
                <input
                    type="text"
                    name="name"
                    maxlength="150"
                    value="<?= e($project['name']) ?>"
                    required
                >
            </label>

            <label>
                Description
                <textarea name="description" rows="3"><?= e($project['description']) ?></textarea>
            </label>

            <label>
                Start Date
                <input
                    type="date"
                    name="start_date"
                    value="<?= e($project['start_date']) ?>"
                    required
                >
            </label>

            <label>
                Deadline
                <input
                    type="date"
                    name="deadline"
                    value="<?= e($project['deadline']) ?>"
                    required
                >
            </label>

            <button type="submit">Update Project</button>
        </form>

    <?php endif; ?>
</section>

<section>
    <h2>Milestones</h2>

    <?php if (is_manager($project)): ?>

        <h3>Add New Milestone</h3>

        <form method="post">
            <?= form_token() ?>

            <input type="hidden" name="action" value="add_milestone">

            <label>
                Milestone Name
                <input type="text" name="title" maxlength="150" required>
            </label>

            <label>
                Target Date
                <input type="date" name="target_date" min="<?= $project['start_date'] ?>" max="<?= $project['deadline'] ?>" required>
            </label>

            <button type="submit">Add Milestone</button>
        </form>

    <?php endif; ?>

    <h3>Milestone List</h3>

    <?php if ($milestones): ?>

        <table border="1">
            <tr>
                <th>Milestone</th>
                <th>Target Date</th>
                <th>Status</th>

                <?php if (is_manager($project)): ?>
                    <th>Action</th>
                <?php endif; ?>
            </tr>

            <?php foreach ($milestones as $milestone): ?>

                <tr>
                    <td><?= e($milestone['title']) ?></td>

                    <td><?= e($milestone['target_date']) ?></td>

                    <td><?= e(ucfirst($milestone['status'])) ?></td>

                    <?php if (is_manager($project)): ?>

                        <td>
                            <form method="post">
                                <?= form_token() ?>

                                <input
                                    type="hidden"
                                    name="action"
                                    value="update_milestone"
                                >

                                <input
                                    type="hidden"
                                    name="milestone_id"
                                    value="<?= (int) $milestone['id'] ?>"
                                >

                                <select name="status">
                                    <option
                                        value="pending"
                                        <?= $milestone['status'] === 'pending' ? 'selected' : '' ?>
                                    >
                                        Pending
                                    </option>

                                    <option
                                        value="completed"
                                        <?= $milestone['status'] === 'completed' ? 'selected' : '' ?>
                                    >
                                        Completed
                                    </option>
                                </select>

                                <button type="submit">Update</button>
                            </form>
                        </td>

                    <?php endif; ?>

                </tr>

            <?php endforeach; ?>

        </table>

    <?php else: ?>

        <p>No milestones have been added yet.</p>

    <?php endif; ?>

</section>

<?php page_bottom(); ?>
