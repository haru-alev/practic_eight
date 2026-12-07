<?php
require __DIR__ . '/config.php';

if (current_user() !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $login = trim((string) ($_POST['login'] ?? ''));
    $pass  = (string) ($_POST['password'] ?? '');
    $pass2 = (string) ($_POST['password2'] ?? '');

    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $login)) {
        $error = 'Логин: 3–20 символов, только латинские буквы, цифры и подчёркивание.';
    } elseif (strlen($pass) < 6) {
        $error = 'Пароль должен содержать не менее 6 символов.';
    } elseif ($pass !== $pass2) {
        $error = 'Пароли не совпадают.';
    } else {
        $users = load_users();
        if (find_user($users, $login) !== null) {
            $error = 'Пользователь с таким логином уже существует.';
        } else {
            $users[] = [
                'login' => $login,
                'hash'  => password_hash($pass, PASSWORD_DEFAULT),
                'role'  => 'user',
                'date'  => date('Y-m-d H:i:s'), // дата и время регистрации
            ];
            save_users($users);
            flash('ok', 'Регистрация прошла успешно. Теперь войдите.');
            header('Location: login.php');
            exit;
        }
    }
}

page_header('Регистрация');
?>
<h1>Регистрация</h1>
<?php if ($error !== ''): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <label>Логин
        <input type="text" name="login" value="<?= e($login) ?>" required maxlength="20" autocomplete="username">
    </label>
    <label>Пароль
        <input type="password" name="password" required minlength="6" autocomplete="new-password">
    </label>
    <label>Повторите пароль
        <input type="password" name="password2" required minlength="6" autocomplete="new-password">
    </label>
    <button class="btn" type="submit">Зарегистрироваться</button>
</form>
<?php page_footer();
