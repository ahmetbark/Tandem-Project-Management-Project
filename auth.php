<?php
require 'includes/bootstrap.php';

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

    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($register) {
        $name = trim($_POST['name'] ?? '');
        if ($name === '' || strlen($name) > 100) {
            $error = 'Enter your name (up to 100 bytes).';
        } elseif (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) {
            $error = 'Use 3 to 30 letters (a-z), numbers or underscores for your username.';
        } elseif (preg_match_all('/./us', $password) < 8 || strlen($password) > 72 || str_contains($password, "\0")) {
            $error = 'Choose a password with at least 8 characters and at most 72 bytes.';
        } elseif ($password !== ($_POST['confirm_password'] ?? '')) {
            $error = 'The passwords do not match.';
        } else {
            try {
                $query = $db->prepare('INSERT INTO users (name, username, password_hash) VALUES (?, ?, ?)');
                $query->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT)]);
                go('auth.php?registered=1');
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) !== 1062) {
                    throw $exception;
                }
                $error = 'This username is already registered.';
            }
        }
    } else {
        $query = $db->prepare('SELECT id, password_hash FROM users WHERE username = ?');
        $query->execute([$username]);
        $user = $query->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            unset($_SESSION['csrf']);
            go('index.php');
        }
        $error = 'Username or password is incorrect. If you are new, create an account first.';
    }
} elseif (isset($_SESSION['user_id'])) {
    go('index.php');
}

if ($register) {
    $title = 'Create an Account';
    $passwordMode = 'new-password';
    $button = 'Register';
} else {
    $title = 'Log In';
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
        <label>Name <input name="name" value="<?= e($name ?? '') ?>" maxlength="100" autocomplete="name" required></label>
    <?php endif; ?>
    <label>Username <input name="username" maxlength="30" value="<?= e($username ?? '') ?>" autocomplete="username" required></label>
    <label>Password <input type="password" name="password" autocomplete="<?= $passwordMode ?>" required></label>
    <?php if ($register): ?>
        <label>Confirm Password <input type="password" name="confirm_password" autocomplete="new-password" required></label>
        <small>Username: 3–30 letters (a-z), numbers or underscores. Password: at least 8 characters.</small>
    <?php endif; ?>
    <button><?= $button ?></button>
</form>
<?php if ($register): ?>
    <p><a href="auth.php">Log In</a></p>
<?php else: ?>
    <p><a href="auth.php?mode=register">Create an Account</a></p>
<?php endif; ?>
<?php page_bottom(); ?>
