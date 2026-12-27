<?php

function is_overdue($task)
{
    return $task['status'] !== 'completed' && $task['deadline'] < date('Y-m-d');
}

function total_spent($db, $projectId)
{
    $query = $db->prepare('SELECT SUM(amount) FROM expenses WHERE project_id = ?');
    $query->execute([$projectId]);
    return (float) $query->fetchColumn();
}

function valid_date(string $value): bool
{
    if (strlen($value) !== 10 || $value < '1000-01-01') {
        return false;
    }

    $date = DateTime::createFromFormat('Y-m-d', $value);
    return $date && $date->format('Y-m-d') === $value;
}

function in_project_dates(string $date, array $project): bool
{
    return valid_date($date) && $date >= $project['start_date'] && $date <= $project['deadline'];
}

function project_members(PDO $db, int $projectId): array
{
    $query = $db->prepare("SELECT u.id, CONCAT(u.name, ' @', u.username)
        FROM project_members pm JOIN users u ON u.id = pm.user_id
        WHERE pm.project_id = ? ORDER BY u.name");
    $query->execute([$projectId]);
    return $query->fetchAll(PDO::FETCH_KEY_PAIR);
}

// Escape user input before displaying it in HTML.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function go(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function require_login(): int
{
    if (!isset($_SESSION['user_id'])) {
        go('auth.php');
    }
    return (int) $_SESSION['user_id'];
}

// A form and its session must have the same token.
function form_token(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function check_form_token(): void
{
    $token = $_POST['csrf'] ?? null;
    if (!is_string($token) || !isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(400);
        exit('Invalid form. Go back and reload the page.');
    }
}

function require_project(PDO $db): array
{
    $userId = require_login();
    $projectId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $query = $db->prepare('SELECT p.*, u.name AS manager_name
        FROM projects p
        JOIN users u ON u.id = p.manager_id
        JOIN project_members pm ON pm.project_id = p.id
        WHERE p.id = ? AND pm.user_id = ?');
    $query->execute([$projectId, $userId]);
    $project = $query->fetch();

    if (!$project) {
        http_response_code(404);
        page_top('Project unavailable');
        echo '<p>This project is unavailable to your account. <a href="index.php">My Projects</a></p>';
        page_bottom();
        exit;
    }
    return $project;
}

function is_manager(array $project): bool
{
    return (int) $project['manager_id'] === (int) $_SESSION['user_id'];
}
