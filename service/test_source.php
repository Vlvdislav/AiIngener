<?php
declare(strict_types=1);

require __DIR__ . '/queue.php';

function expectIds(array $expected, array $actual): void
{
    if ($actual !== $expected) {
        throw new RuntimeException('Получили ' . var_export($actual, true));
    }
}

$source = new MemorySource([['P', 'pending'], ['R', 'reopened'], ['A', 'open']]);
expectIds(['R'], preview($source, 1));
expectIds(['R', 'A'], preview($source, 2));
expectIds([], preview(new MemorySource([]), 1));

$broken = new class implements TicketSource {
    public function snapshot(): array
    {
        throw new ReadFailure('Сбой чтения');
    }
};
expectIds([], preview($broken, 0));
try {
    preview($broken, 1);
    throw new RuntimeException('Сбой чтения потерян');
} catch (ReadFailure) {
    echo "Проверки источников прошли\n";
}
