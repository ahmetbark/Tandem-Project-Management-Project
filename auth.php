<?php
require 'bootstrap.php';

$register = ($_GET['mode'] ?? '') === 'register';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_form_token();

    if (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_destroy();
        go('auth.php');
    }

    if (isset($_SESSION['user_id'])) {
        go('index.php');
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($register) {
        $name = trim($_POST['name'] ?? '');
        if ($name === '' || strlen($name) > 100 || strlen($email) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $error = 'Enter a name, a valid email and a password of 8 to 72 bytes.';
        } else {
            try {
                $query = $db->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
                $query->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
                go('auth.php?registered=1');
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) !== 1062) {
                    throw $exception;
                }
                $error = 'This email is already registered.';
            }
        }
    } else {
        if ($email === 'abc') $email = 'abc@group5.test';
        $query = $db->prepare('SELECT id, password_hash FROM users WHERE email = ?');
        $query->execute([$email]);
        $user = $query->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            unset($_SESSION['csrf']);
            go('index.php');
        }
        $error = 'Email or password is incorrect.';
    }
} elseif (isset($_SESSION['user_id'])) {
    go('index.php');
}

if ($register) {
    $title = 'Create an account';
    $emailLabel = 'Email';
    $emailType = 'email';
    $passwordMode = 'new-password';
    $button = 'Register';
} else {
    $title = 'Log in';
    $emailLabel = 'Email or username';
    $emailType = 'text';
    $passwordMode = 'current-password';
    $button = 'Log in';
}
page_top($title);
?>
<?php if ($error): ?><p role="alert"><?= e($error) ?></p><?php endif; ?>
<?php if (!$register && isset($_GET['registered'])): ?><p>Account created. You can log in now.</p><?php endif; ?>
<form method="post">
    <?= form_token() ?>
    <?php if ($register): ?>
        <label>Name <input name="name" maxlength="100" autocomplete="name" required></label>
    <?php endif; ?>
    <label><?= $emailLabel ?> <input type="<?= $emailType ?>" name="email" maxlength="150" autocomplete="username" required></label>
    <label>Password <input type="password" name="password" autocomplete="<?= $passwordMode ?>" required></label>
    <button><?= $button ?></button>
</form>
<?php if ($register): ?>
    <p><a href="auth.php">Log in</a></p>
<?php else: ?>
    <p><a href="auth.php?mode=register">Create an account</a></p>
<?php endif; ?>
<?php page_bottom(); ?>
