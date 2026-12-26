<?php
$spent = total_spent($db, $projectId);
$remaining = round($project['total_budget'] - $spent, 2);

$query = $db->prepare('SELECT id, assignee_id, title, deadline, status FROM tasks WHERE project_id = ? ORDER BY deadline, id');
$query->execute([$projectId]);
$tasks = $query->fetchAll();
$overdue = 0;
$columns = ['todo' => [], 'in_progress' => [], 'completed' => []];
foreach ($tasks as $task) {
    $status = $task['status'];
    $columns[$status][] = $task;
    if (is_overdue($task)) {
        $overdue++;
    }
}

$total = count($tasks);
$done = count($columns['completed']);
$percent = 0;
if ($total > 0) {
    $percent = round(100 * $done / $total);
}
