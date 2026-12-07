<?php
require __DIR__ . '/config.php';
$user = current_user();

page_header('Главная', $user);
if ($user === null) {
    echo '<h1>Добро пожаловать</h1>';
    echo '<p>Войдите или зарегистрируйтесь, чтобы продолжить.</p>';
    echo '<p><a class="btn" href="login.php">Вход</a> <a class="btn alt" href="register.php">Регистрация</a></p>';
} else {
    echo '<h1>Здравствуйте, ' . e($user['login']) . '!</h1>';
    echo '<p>Ваша роль: <strong>' . e(ROLES[$user['role']] ?? $user['role']) . '</strong></p>';
    echo '<ul>';
    if (in_array($user['role'], ['moderator', 'admin'], true)) {
        echo '<li><a href="users.php">Просмотр всех пользователей</a></li>';
        echo '<li><a href="export.php">Экспорт пользователей в CSV</a></li>';
    }
    if ($user['role'] === 'admin') {
        echo '<li>В списке пользователей вы можете менять роли и удалять пользователей.</li>';
        echo '<li><a href="import.php">Импорт пользователей из CSV</a></li>';
    }
    if ($user['role'] === 'user') {
        echo '<li>Для вашей роли доступен только личный кабинет.</li>';
    }
    echo '</ul>';
}
page_footer();
