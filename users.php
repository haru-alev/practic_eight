<?php
require __DIR__ . '/config.php';

$me = require_role(['moderator', 'admin']);
$isAdmin = ($me['role'] === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isAdmin) {
        http_response_code(403);
        exit('Недостаточно прав.');
    }
    csrf_check();

    $action = (string) ($_POST['action'] ?? '');
    $target = (string) ($_POST['login'] ?? '');
    $users  = load_users();
    $i      = find_user($users, $target);

    if ($i === null) {
        flash('err', 'Пользователь не найден.');
    } elseif ($action === 'role') {
        $newRole = (string) ($_POST['role'] ?? '');
        if (!array_key_exists($newRole, ROLES)) {
            flash('err', 'Недопустимая роль.');
        } elseif (strcasecmp($users[$i]['login'], $me['login']) === 0) {
            flash('err', 'Нельзя изменить собственную роль.');
        } else {
            $users[$i]['role'] = $newRole;
            save_users($users);
            flash('ok', 'Роль пользователя ' . $users[$i]['login'] . ' изменена на «' . ROLES[$newRole] . '».');
        }
    } elseif ($action === 'delete') {
        if ($users[$i]['role'] === 'admin') {
            flash('err', 'Нельзя удалить пользователя с ролью admin.');
        } else {
            $name = $users[$i]['login'];
            unset($users[$i]);
            save_users($users);
            flash('ok', 'Пользователь ' . $name . ' удалён.');
        }
    } else {
        flash('err', 'Неизвестное действие.');
    }
    header('Location: users.php');
    exit;
}

$users = load_users();
page_header('Пользователи', $me);
?>
<h1>Все пользователи (<?= count($users) ?>)</h1>
<div class="table-wrap">
<table>
    <thead>
        <tr>
            <th>№</th><th>Логин</th><th>Роль</th>
            <th>Дата регистрации</th>
            <?php if ($isAdmin): ?><th>Действия</th><?php endif; ?>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $n => $u): ?>
        <tr>
            <td><?= $n + 1 ?></td>
            <td><?= e($u['login']) ?></td>
            <td><?= e(ROLES[$u['role']] ?? $u['role']) ?></td>
            <td><?= e($u['date'] ?? '—') ?></td>
            <?php if ($isAdmin): ?>
            <td>
                <?php if (strcasecmp($u['login'], $me['login']) === 0): ?>
                    <em>это вы</em>
                <?php else: ?>
                    <form method="post" class="inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="role">
                        <input type="hidden" name="login" value="<?= e($u['login']) ?>">
                        <select name="role">
                            <?php foreach (ROLES as $code => $title): ?>
                                <option value="<?= e($code) ?>"<?= $u['role'] === $code ? ' selected' : '' ?>><?= e($title) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn small" type="submit">Сменить роль</button>
                    </form>
                    <?php if ($u['role'] !== 'admin'): ?>
                    <form method="post" class="inline" onsubmit="return confirm('Удалить пользователя <?= e($u['login']) ?>?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="login" value="<?= e($u['login']) ?>">
                        <button class="btn small danger" type="submit">Удалить</button>
                    </form>
                    <?php else: ?>
                        <em>admin удалить нельзя</em>
                    <?php endif; ?>
                <?php endif; ?>
            </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php page_footer();
