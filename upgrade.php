<?php
// Keep the original address mapping for recovery, outside the application tables.
if (!isset($db)) exit;
$db->exec('CREATE TABLE IF NOT EXISTS legacy_logins AS SELECT id, email FROM users');
$db->exec('ALTER TABLE users ADD COLUMN IF NOT EXISTS username VARCHAR(30) UNIQUE');

$users = $db->query("SELECT id, email FROM users
    ORDER BY email = 'abc@group5.test' DESC, email = 'member@group5.test' DESC, id");
$used = [];
$update = $db->prepare('UPDATE users SET username = ? WHERE id = ?');
$db->beginTransaction();
foreach ($users as $user) {
    $prefix = strtolower(explode('@', $user['email'])[0]);
    $base = substr(preg_replace('/[^a-z0-9_]/', '_', $prefix), 0, 30);
    if (strlen($base) < 3) $base = 'user_' . $user['id'];
    if ($base === 'member' && $user['email'] !== 'member@group5.test') $base = 'member_' . $user['id'];
    $username = $base;
    $number = 1;
    while (isset($used[$username])) {
        $username = substr($base, 0, 18) . '_' . $number++;
    }
    $used[$username] = true;
    $update->execute([$username, $user['id']]);
}
$db->commit();
$db->exec('ALTER TABLE users MODIFY username VARCHAR(30) NOT NULL, DROP COLUMN email');

// A previous installation may only have the manager demo account.
if (!isset($used['member'])) {
    $add = $db->prepare('INSERT INTO users (name, username, password_hash) VALUES (?, ?, ?)');
    $add->execute(['Demo Member', 'member', password_hash('member123', PASSWORD_DEFAULT)]);
}
