<?php
declare(strict_types=1);

require_once __DIR__ . '/queue.php';

function migrate(PDO $db): void
{
    $db->beginTransaction();
    try {
        $version = (int)$db->query('PRAGMA user_version')->fetchColumn();
        if ($version > 2 || $version < 0) {
            throw new RuntimeException('Неизвестная версия схемы');
        }
        if ($version === 0) {
            $db->exec('CREATE TABLE tickets (
                position INTEGER PRIMARY KEY,
                ticket_id TEXT NOT NULL UNIQUE,
                status TEXT NOT NULL
            ) STRICT');
            $db->exec('PRAGMA user_version = 1');
            $version = 1;
        }
        if ($version === 1) {
            $db->exec("ALTER TABLE tickets ADD COLUMN channel TEXT NOT NULL DEFAULT 'unknown'");
            $db->exec('PRAGMA user_version = 2');
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

final readonly class SqliteSource implements TicketSource
{
    public function __construct(private PDO $db) {}

    public function snapshot(): array
    {
        try {
            return $this->db->query(
                'SELECT ticket_id, status FROM tickets ORDER BY position ASC'
            )->fetchAll(PDO::FETCH_NUM);
        } catch (PDOException $error) {
            throw new ReadFailure('Ошибка чтения SQLite', 0, $error);
        }
    }
}
