<?php
declare(strict_types=1);

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

const DATA_FILE = __DIR__ . '/data/users.json';

const ROLES = [
    'user'      => 'Пользователь',
    'moderator' => 'Модератор',
    'admin'     => 'Администратор',
];

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function load_users(): array
{
    if (!file_exists(DATA_FILE)) {
        $seed = [[
            'login' => 'admin',
            'hash'  => password_hash('Admin12345', PASSWORD_DEFAULT),
            'role'  => 'admin',
            'date'  => date('Y-m-d H:i:s'),
        ]];
        save_users($seed);
        return $seed;
    }
    $users = json_decode((string) file_get_contents(DATA_FILE), true);
    return is_array($users) ? $users : [];
}

function save_users(array $users): void
{
    $dir = dirname(DATA_FILE);
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    file_put_contents(
        DATA_FILE,
        json_encode(array_values($users), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        LOCK_EX
    );
}

function find_user(array $users, string $login): ?int
{
    foreach ($users as $i => $u) {
        if (strcasecmp($u['login'], $login) === 0) {
            return $i;
        }
    }
    return null;
}

function current_user(): ?array
{
    if (empty($_SESSION['login'])) {
        return null;
    }
    $users = load_users();
    $i = find_user($users, (string) $_SESSION['login']);
    if ($i === null) {
        unset($_SESSION['login']);
        return null;
    }
    return $users[$i];
}

function require_login(): array
{
    $u = current_user();
    if ($u === null) {
        header('Location: login.php');
        exit;
    }
    return $u;
}

function require_role(array $allowed): array
{
    $u = require_login();
    if (!in_array($u['role'], $allowed, true)) {
        http_response_code(403);
        page_header('Доступ запрещён', $u);
        echo '<h1>403. Доступ запрещён</h1><p>У вашей роли нет прав для этой страницы.</p>';
        page_footer();
        exit;
    }
    return $u;
}

function flash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Ошибка безопасности (CSRF). Обновите страницу и повторите действие.');
    }
}

function page_header(string $title, ?array $user = null): void
{
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . '</title><link rel="stylesheet" href="style.css"></head><body>';
    echo '<header class="top"><a class="brand" href="index.php">Практическая работа</a><nav>';
    if ($user !== null) {
        echo '<a href="index.php">Главная</a>';
        if (in_array($user['role'], ['moderator', 'admin'], true)) {
            echo '<a href="users.php">Пользователи</a>';
            echo '<a href="export.php">Экспорт CSV</a>';
        }
        if ($user['role'] === 'admin') { echo '<a href="import.php">Импорт CSV</a>'; }
        echo '<span class="who">' . e($user['login']) . ' (' . e(ROLES[$user['role']] ?? $user['role']) . ')</span>';
        echo '<a href="logout.php">Выйти</a>';
    } else {
        echo '<a href="login.php">Вход</a><a href="register.php">Регистрация</a>';
    }
    echo '</nav></header><main>';
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="flash ' . ($f['type'] === 'ok' ? 'ok' : 'err') . '">' . e($f['text']) . '</div>';
    }
}

function page_footer(): void
{
    echo '</main></body></html>';
}
