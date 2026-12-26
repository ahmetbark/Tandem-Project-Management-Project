<?php
require 'bootstrap.php';
$project = require_project($db);
$projectId = $project['id'];
$reportOnly = true;
require 'summary.php';

$members = project_members($db, $projectId);
$emptyRow = ['assigned' => 0, 'completed' => 0, 'overdue' => 0];
$stats = array_fill_keys(array_keys($members), $emptyRow);
foreach ($tasks as $task) {
    $id = $task['assignee_id'] ?? 0;
    if ($id == 0 && !isset($members[0])) {
        $members[0] = 'Unassigned';
        $stats[0] = $emptyRow;
    }
    $stats[$id]['assigned']++;
    if ($task['status'] === 'completed') {
        $stats[$id]['completed']++;
    } elseif ($task['deadline'] < $today) {
        $stats[$id]['overdue']++;
    }
}

$query = $db->prepare('SELECT d.status, COUNT(*) FROM deliverables d
    JOIN tasks t ON t.id = d.task_id WHERE t.project_id = ? GROUP BY d.status');
$query->execute([$projectId]);
$files = $query->fetchAll(PDO::FETCH_KEY_PAIR);

$query = $db->prepare("SELECT COUNT(*) AS total, COUNT(CASE WHEN status = 'completed' THEN 1 END) AS done
                       FROM milestones WHERE project_id = ?");
$query->execute([$projectId]);
$milestones = $query->fetch();
page_top('Project Performance Report', $project);
?>
<article class="report">
    <div class="report-date">
        <time><?= date('d M Y') ?></time>
        <button type="button" onclick="window.print()">Print Report</button>
    </div>
    <section>
        <h2>Project Progress</h2>
        <strong><?= $percent ?>% complete</strong>
        <progress aria-label="Task completion" max="100" value="<?= $percent ?>"></progress>
        <p><?= $done ?> of <?= $total ?> tasks completed, <?= $overdue ?> overdue</p>
        <p><?= $milestones['done'] ?> of <?= $milestones['total'] ?> milestones completed</p>
    </section>
    <section>
        <h2>Team Performance</h2>
        <table>
            <thead><tr><th>Member</th><th>Assigned</th><th>Completed</th><th>Overdue</th></tr></thead>
            <tbody>
            <?php foreach ($members as $id => $name): ?>
                <tr>
                    <td><?= e($name) ?></td>
                    <td><?= $stats[$id]['assigned'] ?></td>
                    <td><?= $stats[$id]['completed'] ?></td>
                    <td><?= $stats[$id]['overdue'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <div class="report-columns">
        <section>
            <h2>Budget Summary</h2>
            <dl>
                <dt>Total budget</dt><dd><?= number_format($project['total_budget'], 2) ?> TRY</dd>
                <dt>Spent</dt><dd><?= number_format($spent, 2) ?> TRY</dd>
                <dt>Remaining</dt><dd><?= number_format($remaining, 2) ?> TRY</dd>
            </dl>
            <?php if ($remaining < 0): ?><strong>Budget exceeded by <?= number_format(-$remaining, 2) ?> TRY</strong><?php endif; ?>
        </section>
        <section>
            <h2>Deliverable Summary</h2>
            <dl>
                <dt>Approved</dt><dd><?= $files['approved'] ?? 0 ?></dd>
                <dt>Pending</dt><dd><?= $files['pending'] ?? 0 ?></dd>
                <dt>Needs revision</dt><dd><?= $files['needs_revision'] ?? 0 ?></dd>
            </dl>
        </section>
    </div>
</article>
<?php page_bottom(); ?>
