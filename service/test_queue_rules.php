<?php
declare(strict_types=1);

require __DIR__ . '/queue_rules.php';

$cases = [
    "Возврат" => [[["P", "pending"], ["R", "reopened"], ["A", "open"]], 1, ["R"]],
    "Без приоритета" => [[["A", "open"], ["R", "reopened"]], 1, ["A"]],
    'Закрытая заявка не занимает место' => [[['A', 'closed'], ['B', 'open']], 1, ['B']],
    'Порядок и лимит' => [[['Z', 'open'], ['A', 'open'], ['K', 'open']], 2, ['Z', 'A']],
    'Пустая очередь' => [[], 1, []],
    'Нулевой лимит' => [[['A', 'open']], 0, []],
    'Точный статус и запас мест' => [[['A', 'pending'], ['B', 'OPEN'], ['C', 'open']], 5, ['C']],
    'Отрицательный лимит' => [[], -1, ValueError::class],
    'Флаг' => [[], true, TypeError::class],
    'Числовая строка' => [[], '1', TypeError::class],
    'Вещественное число' => [[], 1.0, TypeError::class],
    'Нет значения' => [[], null, TypeError::class],
];

$failed = 0;
foreach ($cases as $name => [$tickets, $limit, $expected]) {
    $before = $tickets;
    try {
        $actual = selectIds($tickets, $limit);
    } catch (Throwable $error) {
        $actual = $error::class;
    }
    if ($actual !== $expected || $tickets !== $before) {
        ++$failed;
        fprintf(STDERR, "%s: ожидали %s, получили %s%s\n", $name,
            var_export($expected, true), var_export($actual, true),
            $tickets !== $before ? ' (вход изменён)' : '');
    }
}
printf("Проверок: %d, ошибок: %d\n", count($cases), $failed);
exit($failed === 0 ? 0 : 1);
