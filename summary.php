<?php
// Shared by Overview, Budget and Reports.
$query = $db->prepare('SELECT COALESCE(SUM(amount), 0) FROM expenses WHERE project_id = ?');
$query->execute([$projectId]);
$spent = $query->fetchColumn();
$remaining = round($project['total_budget'] - $spent, 2);

$query = $db->prepare('SELECT id, assignee_id, title, deadline, status FROM tasks WHERE project_id = ? ORDER BY deadline, id');
$query->execute([$projectId]);
$tasks = $query->fetchAll();
$overdue = 0;
$columns = ['todo' => [], 'in_progress' => [], 'completed' => []];
$today = date('Y-m-d');
foreach ($tasks as $task) {
    $columns[$task['status']][] = $task;
    if ($task['status'] === 'completed') {
        continue;
    }
    if ($task['deadline'] < $today) {
        $overdue++;
    }
}
$counts = array_map('count', $columns);
$total = count($tasks);
$done = $counts['completed'];
$percent = 0;
if ($total > 0) {
    $percent = round(100 * $done / $total);
}
if (!empty($reportOnly)) return;
?>
<section>
    <strong>Remaining budget: <?= number_format($remaining, 2) ?> TRY</strong>
    <p>Spent <?= number_format($spent, 2) ?> of <?= number_format($project['total_budget'], 2) ?> TRY</p>
    <?php if ($remaining < 0): ?><p class="over-budget" role="alert">Budget exceeded by <?= number_format(-$remaining, 2) ?> TRY</p><?php endif; ?>
    <label>Tasks completed: <?= $done ?> of <?= $total ?> (<?= $percent ?>%) <span>Overdue: <?= $overdue ?></span>
        <progress max="100" value="<?= $percent ?>"></progress>
    </label>
</section>
