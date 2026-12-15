<?php
declare(strict_types=0);

require __DIR__ . '/queue_rules.php';

$tickets = [['R', 'reopened'], ['A', 'open']];
if (selectIds($tickets, 1) !== ['R']) {
    throw new RuntimeException('Не работает вызов с целым лимитом');
}

try {
    $result = selectIds($tickets, '1');
} catch (TypeError $error) {
    echo "Строковый лимит отклонён\n";
    exit(0);
}

fwrite(STDERR, 'Строковый лимит принят, результат ' . var_export($result, true) . PHP_EOL);
exit(1);
