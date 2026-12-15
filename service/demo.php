<?php
declare(strict_types=1);

require __DIR__ . '/cli.php';

$source = new MemorySource([['P', 'pending'], ['R', 'reopened'], ['A', 'open']]);
exit(runQueue($argv, $source));
