<?php
declare(strict_types=1);

require_once __DIR__ . '/queue_rules.php';

final class ReadFailure extends RuntimeException {}

interface TicketSource
{
    /** @return list<array{string,string}> В порядке обслуживания.
     *  @throws ReadFailure
     */
    public function snapshot(): array;
}

final readonly class MemorySource implements TicketSource
{
    public function __construct(private array $rows) {}

    public function snapshot(): array
    {
        return $this->rows;
    }
}

function preview(TicketSource $source, int $limit): array
{
    if ($limit < 0) {
        throw new ValueError('Отрицательный лимит');
    }
    return $limit === 0 ? [] : selectIds($source->snapshot(), $limit);
}
