<?php
declare(strict_types=1);

require __DIR__ . '/sqlite.php';

function checkDb(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
}

$db = new PDO('sqlite::memory:');
$source = new SqliteSource($db);
echo 'SQLite ', $db->query('SELECT sqlite_version()')->fetchColumn(), PHP_EOL;
try {
    preview($source, 1);
    throw new RuntimeException('Отсутствие таблицы скрыто');
} catch (ReadFailure $error) {
    checkDb($error->getPrevious() instanceof PDOException, 'Потеряна причина');
}

migrate($db);
checkDb(preview($source, 1) === [], 'Ожидалась пустая очередь');
checkDb((int)$db->query('PRAGMA user_version')->fetchColumn() === 2, 'Версия новой базы');

// Независимый снимок схемы прежнего выпуска.
$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE tickets (
    position INTEGER PRIMARY KEY, ticket_id TEXT NOT NULL UNIQUE, status TEXT NOT NULL
) STRICT');
$db->exec('PRAGMA user_version = 1');
$insert = $db->prepare('INSERT INTO tickets (position, ticket_id, status) VALUES (?, ?, ?)');
foreach ([[30, 'A', 'open'], [10, 'P', 'pending'], [20, 'R', 'reopened']] as $row) {
    $insert->execute($row);
}
$read = fn() => $db->query(
    'SELECT position, ticket_id, status FROM tickets ORDER BY position'
)->fetchAll(PDO::FETCH_NUM);
$before = $read();
migrate($db);
checkDb($before === $read(), 'Данные старых заявок изменились');
checkDb($db->query('SELECT channel FROM tickets')->fetchAll(PDO::FETCH_COLUMN)
    === ['unknown', 'unknown', 'unknown'], 'Канал старых заявок');
$db->exec("UPDATE tickets SET channel = 'mail' WHERE ticket_id = 'R'");
migrate($db);
checkDb($db->query("SELECT channel FROM tickets WHERE ticket_id = 'R'")->fetchColumn()
    === 'mail', 'Повторный запуск затёр канал');
$source = new SqliteSource($db);
$db->exec('PRAGMA reverse_unordered_selects = ON');
checkDb(preview($source, 1) === ['R'], 'Нарушена очередь');
checkDb(preview($source, 2) === ['R', 'A'], 'Нарушен порядок');
$db->exec('PRAGMA user_version = 3');
try {
    migrate($db);
    throw new LogicException('Неизвестная схема принята');
} catch (RuntimeException $error) {
    checkDb($error->getMessage() === 'Неизвестная версия схемы', 'Иная ошибка');
}
checkDb(!$db->inTransaction() && $before === $read()
    && (int)$db->query('PRAGMA user_version')->fetchColumn() === 3, 'Откат');
echo "Проверки SQLite прошли\n";
