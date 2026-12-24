<?php
require 'bootstrap.php';
$project = require_project($db);
$projectId = $project['id'];
page_top('Progress report', $project);
require 'summary.php';

$query = $db->prepare("SELECT COUNT(*) AS total, COUNT(CASE WHEN status = 'completed' THEN 1 END) AS done
                       FROM milestones WHERE project_id = ?");
$query->execute([$projectId]);
$milestones = $query->fetch();
?>
<section>
    <h2>Task breakdown</h2>
    <table>
        <tr><th>To do</th><td><?= $counts['todo'] ?></td></tr>
        <tr><th>In progress</th><td><?= $counts['in_progress'] ?></td></tr>
        <tr><th>Completed</th><td><?= $done ?></td></tr>
    </table>
    <h2>Milestones</h2>
    <p><?= $milestones['done'] ?> of <?= $milestones['total'] ?> completed</p>
    <a href="planning.php?id=<?= $projectId ?>">View milestones</a>
</section>
<?php page_bottom(); ?>
