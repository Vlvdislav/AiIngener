<?php
declare(strict_types=1);

/**
 * @param list<array{string, string}> $tickets Пары ID и статуса в порядке очереди.
 * @return list<string>
 */
function selectIds(array $tickets, mixed $limit): array
{
    if (!is_int($limit)) {
        throw new TypeError('Лимит должен иметь тип int');
    }
    if ($limit < 0) {
        throw new ValueError('Лимит не может быть отрицательным');
    }

    $selected = [];
    foreach ($tickets as [$id, $status]) {
        if (count($selected) === $limit) {
            break;
        }
        if (in_array($status, ['open', 'reopened'], true)) {
            $selected[] = $id;
        }
    }
    return $selected;
}
