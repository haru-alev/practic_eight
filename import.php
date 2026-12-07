<?php
require __DIR__ . '/config.php';

$me = require_role(['admin']);

$report = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $added = 0;
    $skipped = [];

    $file = $_FILES['csv'] ?? null;
    if ($file === null || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        flash('err', 'Файл не загружен. Выберите CSV-файл и повторите.');
        header('Location: import.php');
        exit;
    }
    if ($file['size'] > 1024 * 1024) {
        flash('err', 'Файл слишком большой (максимум 1 МБ).');
        header('Location: import.php');
        exit;
    }
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        flash('err', 'Допускаются только файлы с расширением .csv.');
        header('Location: import.php');
        exit;
    }

    $users = load_users();
    $h = fopen($file['tmp_name'], 'r');
    $line = 0;
    while (($row = fgetcsv($h, 0, ';', '"', '')) !== false) {
        $line++;
        if ($row === [null] || $row === []) {
            continue;
        }
        if ($line === 1) {
            $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $row[0]);
            if (strtolower(trim((string) $row[0])) === 'login') {
                continue;
            }
        }
        if (count($row) < 4) {
            $skipped[] = "строка $line: ожидается 4 поля login;hash;role;date";
            continue;
        }
        [$login, $hash, $role, $date] = array_map('trim', array_slice($row, 0, 4));

        if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $login)) {
            $skipped[] = "строка $line: недопустимый логин";
        } elseif ((password_get_info($hash)['algoName'] ?? 'unknown') === 'unknown') {
            $skipped[] = "строка $line ($login): хэш пароля не распознан";
        } elseif (!array_key_exists($role, ROLES)) {
            $skipped[] = "строка $line ($login): неизвестная роль «$role»";
        } elseif ($date !== '' && (($d = DateTime::createFromFormat('Y-m-d H:i:s', $date)) === false || $d->format('Y-m-d H:i:s') !== $date)) {
            $skipped[] = "строка $line ($login): дата должна быть в формате ГГГГ-ММ-ДД ЧЧ:ММ:СС";
        } elseif (find_user($users, $login) !== null) {
            $skipped[] = "строка $line ($login): такой логин уже существует";
        } else {
            $users[] = [
                'login' => $login,
                'hash'  => $hash,
                'role'  => $role,
                'date'  => $date !== '' ? $date : date('Y-m-d H:i:s'),
            ];
            $added++;
        }
    }
    fclose($h);

    if ($added > 0) {
        save_users($users);
    }
    $report = ['added' => $added, 'skipped' => $skipped];
}

page_header('Импорт пользователей', $me);
?>
<h1>Импорт пользователей из CSV</h1>
<p>Формат файла (разделитель — точка с запятой): <code>login;hash;role;date</code>.
   Строка заголовка необязательна. Роли: <code>user</code>, <code>moderator</code>, <code>admin</code>.
   Дата: <code>ГГГГ-ММ-ДД ЧЧ:ММ:СС</code>. Пользователи с уже существующим логином пропускаются.</p>

<?php if ($report !== null): ?>
    <div class="flash <?= $report['added'] > 0 ? 'ok' : 'err' ?>">
        Добавлено пользователей: <?= (int) $report['added'] ?>. Пропущено строк: <?= count($report['skipped']) ?>.
    </div>
    <?php if ($report['skipped']): ?>
        <ul class="errors">
        <?php foreach (array_slice($report['skipped'], 0, 30) as $msg): ?>
            <li><?= e($msg) ?></li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?>
    <label>CSV-файл
        <input type="file" name="csv" accept=".csv,text/csv" required>
    </label>
    <button class="btn" type="submit">Импортировать</button>
</form>
<?php page_footer();
