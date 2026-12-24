<?php
// Shared by Overview, Budget and Reports.
$query = $db->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE project_id = ?');
$query->execute([$projectId]);
$spent = $query->fetchColumn();
$remaining = round($project['total_budget'] - $spent, 2);

$query = $db->prepare('SELECT title, deadline, status FROM tasks WHERE project_id = ? ORDER BY deadline');
$query->execute([$projectId]);
$tasks = $query->fetchAll();
$counts = ['todo' => 0, 'in_progress' => 0, 'completed' => 0];
$overdue = 0;
$next = [];
foreach ($tasks as $task) {
    $counts[$task['status']]++;
    if ($task['status'] === 'completed') continue;
    if ($task['deadline'] < date('Y-m-d')) {
        $overdue++;
    } elseif (count($next) < 3) {
        $next[] = $task;
    }
}
$total = count($tasks);
$done = $counts['completed'];
$percent = $total ? round(100 * $done / $total) : 0;
?>
<section>
    <strong>Remaining budget: <?= number_format($remaining, 2) ?> TRY</strong>
    <p>Spent <?= number_format($spent, 2) ?> of <?= number_format($project['total_budget'], 2) ?> TRY</p>
    <?php if ($remaining < 0): ?><p role="alert">Budget exceeded</p><?php endif; ?>
    <label>Tasks completed: <?= $done ?> of <?= $total ?> (<?= $percent ?>%) · Overdue: <?= $overdue ?>
        <progress max="100" value="<?= $percent ?>"></progress>
    </label>
</section>
