<?php
require __DIR__ . '/config.php';

if (current_user() !== null) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim((string) ($_POST['login'] ?? ''));
    $pass  = (string) ($_POST['password'] ?? '');

    $users = load_users();
    $i = find_user($users, $login);
    if ($i !== null && password_verify($pass, $users[$i]['hash'])) {
        session_regenerate_id(true);
        $_SESSION['login'] = $users[$i]['login'];
        header('Location: index.php');
        exit;
    }
    $error = 'Неверный логин или пароль.';
}

page_header('Вход');
?>
<h1>Вход</h1>
<?php if ($error !== ''): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <label>Логин
        <input type="text" name="login" required autocomplete="username">
    </label>
    <label>Пароль
        <input type="password" name="password" required autocomplete="current-password">
    </label>
    <button class="btn" type="submit">Войти</button>
</form>
<?php page_footer();
