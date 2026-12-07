<?php
require __DIR__ . '/config.php';

require_role(['moderator', 'admin']);

$users = load_users();

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="users_' . date('Ymd_His') . '.csv"');

$out = fopen('php://output', 'w');

fputcsv($out, ['login', 'hash', 'role', 'date'], ';', '"', '');
foreach ($users as $u) {
    fputcsv($out, [$u['login'], $u['hash'], $u['role'], $u['date'] ?? ''], ';', '"', '');
}
fclose($out);
exit;
