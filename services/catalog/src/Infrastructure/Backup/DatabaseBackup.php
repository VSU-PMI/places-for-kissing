<?php

declare(strict_types=1);

namespace App\Infrastructure\Backup;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

/**
 * Выгрузка всех таблиц сервиса в Snapshot и восстановление из него.
 */
final readonly class DatabaseBackup
{
    public const string SERVICE = 'catalog';

    /**
     * Таблицы сервиса: сначала те, на которые ссылаются другие. Новую таблицу нужно добавить сюда,
     * иначе она не попадёт в выгрузку; это проверяет интеграционный тест.
     */
    public const array TABLES = ['genre', 'person', 'film', 'film_genre', 'film_person', 'audit_log'];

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
                    sprintf('SELECT * FROM %s', $this->connection->quoteSingleIdentifier($table)),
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
        // В выгрузках, сделанных до появления аудита, журнала нет: считаем его пустым.
        $tables = $snapshot->tables + ['audit_log' => []];

        $unknown = array_diff(array_keys($tables), self::TABLES);
        if ($unknown !== []) {
            throw new InvalidSnapshot(sprintf('Unknown table "%s"', reset($unknown)));
        }
        $missing = array_diff(self::TABLES, array_keys($tables));
        if ($missing !== []) {
            throw new InvalidSnapshot(sprintf('Table "%s" is missing in the export', reset($missing)));
        }

        $this->connection->beginTransaction();
        try {
            // Восстановление возвращает поля аудита и журнал как были, новых записей не создаёт.
            $this->connection->executeStatement("SET LOCAL audit.enabled = 'off'");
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
                $columns = $this->columnsOf($table);
                foreach ($tables[$table] as $row) {
                    $this->insert($table, $columns, $row);
                }
                $restored[$table] = count($tables[$table]);
            }

            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();

            throw $exception;
        }

        return $restored;
    }

    /**
     * @return list<string>
     */
    private function columnsOf(string $table): array
    {
        return array_map('strval', $this->connection->fetchFirstColumn(
            'SELECT column_name FROM information_schema.columns WHERE table_schema = current_schema() AND table_name = ?',
            [$table],
        ));
    }

    /**
     * @param list<string>               $columns столбцы таблицы в базе
     * @param array<string, scalar|null> $row
     */
    private function insert(string $table, array $columns, array $row): void
    {
        foreach (array_keys($row) as $column) {
            if (!in_array($column, $columns, true)) {
                throw new InvalidSnapshot(sprintf('Table "%s" has no column "%s"', $table, $column));
            }
        }

        $types = [];
        foreach (array_values($row) as $value) {
            $types[] = match (true) {
                $value === null => ParameterType::NULL,
                is_bool($value) => ParameterType::BOOLEAN,
                is_int($value) => ParameterType::INTEGER,
                default => ParameterType::STRING,
            };
        }

        $this->connection->executeStatement(
            sprintf(
                'INSERT INTO %s (%s) VALUES (%s)',
                $this->connection->quoteSingleIdentifier($table),
                implode(', ', array_map($this->connection->quoteSingleIdentifier(...), array_keys($row))),
                implode(', ', array_fill(0, count($row), '?')),
            ),
            array_values($row),
            $types,
        );
    }
}
