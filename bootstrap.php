
<?php
session_start();
date_default_timezone_set('Europe/Istanbul');

require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/layout.php';

$db = new PDO('mysql:host=127.0.0.1;dbname=group5;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

// Older installations used email addresses.
if ($db->query("SHOW COLUMNS FROM users LIKE 'email'")->fetch()) {
    require 'upgrade.php';
}

if (isset($_SESSION['user_id'])) {
    $query = $db->prepare('SELECT name, username FROM users WHERE id = ?');
    $query->execute([$_SESSION['user_id']]);
    $account = $query->fetch();

    if (!$account) {
        $_SESSION = [];
        session_regenerate_id(true);
        go('auth.php');
    }
}

$statuses = ['todo' => 'To do', 'in_progress' => 'In progress', 'completed' => 'Completed'];
