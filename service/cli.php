<?php
declare(strict_types=1);

require_once __DIR__ . '/queue.php';

function runQueue(array $args, TicketSource $source): int
{
    $raw = $args[1] ?? '';
    if (count($args) !== 2 || !preg_match('/\A(?:0|[1-9][0-9]*)\z/', $raw)
        || (string)(int)$raw !== $raw) {
        fwrite(STDERR, "Ожидается целое число от 0 до " . PHP_INT_MAX . " без ведущих нулей\n");
        return 2;
    }
    try {
        $ids = preview($source, (int)$raw);
    } catch (ReadFailure) {
        fwrite(STDERR, "Не удалось прочитать очередь\n");
        return 1;
    }
    echo json_encode($ids, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), PHP_EOL;
    return 0;
}
