<?php

declare(strict_types=1);

namespace App\Infrastructure\Backup;

use App\Domain\User\Role;
use Doctrine\DBAL\Connection;
use Symfony\Component\Uid\Uuid;

/**
 * Выгрузка всех таблиц сервиса в Snapshot и восстановление из него.
 */
final readonly class DatabaseBackup
{
    public const string SERVICE = 'auth';

    /**
     * Таблицы сервиса: сначала те, на которые ссылаются другие. Новую таблицу нужно добавить сюда,
     * иначе она не попадёт в выгрузку.
     */
    public const array TABLES = ['app_user'];

    public function __construct(
        private Connection $connection,
    ) {
    }

    /**
     * Данные всех таблиц на один момент времени: в одной транзакции со снимком базы.
     */
    public function export(): Snapshot
    {
        $this->connection->beginTransaction();
        try {
            $this->connection->executeStatement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');

            $tables = [];
            foreach (self::TABLES as $table) {
                // Порядок по идентификатору (UUID версии 7 растёт со временем) делает файл одинаковым при повторной выгрузке.
                $tables[$table] = $this->connection->fetchAllAssociative(
                    sprintf('SELECT * FROM %s ORDER BY id', $this->connection->quoteSingleIdentifier($table)),
                );
            }
            $exportedAt = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        } finally {
            $this->connection->rollBack();
        }

        return new Snapshot(self::SERVICE, $exportedAt, $tables);
    }

    /**
     * Приводит базу к состоянию из выгрузки. Всё делается одной транзакцией: при ошибке база остаётся как была.
     *
     * @param bool $replace false: восстанавливать только в пустую базу; true: сначала стереть имеющиеся данные
     *
     * @return array<string, int> имя таблицы → число восстановленных строк
     *
     * @throws InvalidSnapshot
     * @throws DatabaseNotEmpty
     */
    public function restore(Snapshot $snapshot, bool $replace): array
    {
        if ($snapshot->service !== self::SERVICE) {
            throw new InvalidSnapshot(sprintf('Export belongs to service "%s"', $snapshot->service));
        }
        $unknown = array_diff(array_keys($snapshot->tables), self::TABLES);
        if ($unknown !== []) {
            throw new InvalidSnapshot(sprintf('Unknown table "%s"', reset($unknown)));
        }
        $missing = array_diff(self::TABLES, array_keys($snapshot->tables));
        if ($missing !== []) {
            throw new InvalidSnapshot(sprintf('Table "%s" is missing in the export', reset($missing)));
        }

        $this->connection->beginTransaction();
        try {
            // Пока идёт восстановление, никто не должен менять эти таблицы.
            $this->connection->executeStatement(sprintf('LOCK TABLE %s IN ACCESS EXCLUSIVE MODE', implode(', ', self::TABLES)));

            foreach (array_reverse(self::TABLES) as $table) {
                if (!$replace && (int) $this->connection->fetchOne(sprintf('SELECT count(*) FROM %s', $table)) > 0) {
                    throw new DatabaseNotEmpty($table);
                }
            }
            if ($replace) {
                foreach (array_reverse(self::TABLES) as $table) {
                    $this->connection->executeStatement(sprintf('DELETE FROM %s', $table));
                }
            }

            $restored = [];
            foreach (self::TABLES as $table) {
                foreach ($snapshot->tables[$table] as $row) {
                    $this->insert($table, $row);
                }
                $restored[$table] = count($snapshot->tables[$table]);
            }

            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();

            throw $exception;
        }

        return $restored;
    }

    /** @param array<string, scalar|null> $row */
    private function insert(string $table, array $row): void
    {
        $columns = ['id', 'login', 'password_hash', 'role'];
        if (count($row) !== count($columns) || array_diff($columns, array_keys($row)) !== []) {
            throw new InvalidSnapshot('Unexpected app_user columns');
        }
        foreach ($columns as $column) {
            if (!is_string($row[$column]) || $row[$column] === '') {
                throw new InvalidSnapshot(sprintf('Invalid app_user field "%s"', $column));
            }
        }
        if (!Uuid::isValid($row['id']) || Role::tryFrom($row['role']) === null) {
            throw new InvalidSnapshot('Invalid app_user ID or role');
        }

        $this->connection->insert($table, $row);
    }
}
