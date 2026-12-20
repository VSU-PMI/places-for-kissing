<?php

declare(strict_types=1);

namespace App\Infrastructure\Backup;

/**
 * Файл выгрузки: заголовок и строки всех таблиц сервиса.
 *
 * {"format": "cinema-export", "version": 1, "service": "scheduling", "exportedAt": "2026-12-10T09:00:00Z",
 *  "tables": {"booking": [{...}], "ticket": [{...}]}}
 *
 * Строки таблиц записаны как есть, по именам столбцов базы. Время хранится в том виде, в каком его
 * отдаёт PostgreSQL, вместе со смещением часового пояса, поэтому при восстановлении моменты не сдвигаются.
 */
final readonly class Snapshot
{
    public const string FORMAT = 'cinema-export';
    public const int VERSION = 1;

    /**
     * @param array<string, list<array<string, scalar|null>>> $tables имя таблицы → строки
     */
    public function __construct(
        public string $service,
        public \DateTimeImmutable $exportedAt,
        public array $tables,
    ) {
    }

    public function toJson(): string
    {
        return json_encode([
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'service' => $this->service,
            'exportedAt' => $this->exportedAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            'tables' => $this->tables === [] ? new \stdClass() : $this->tables,
        ], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_THROW_ON_ERROR);
    }

    /**
     * @throws InvalidSnapshot если это не файл выгрузки этого сервиса или он повреждён
     */
    public static function fromJson(string $json, string $expectedService): self
    {
        try {
            $data = json_decode($json, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new InvalidSnapshot('File is not valid JSON');
        }

        if (!is_array($data) || ($data['format'] ?? null) !== self::FORMAT) {
            throw new InvalidSnapshot('File is not a cinema export');
        }
        if (($data['version'] ?? null) !== self::VERSION) {
            throw new InvalidSnapshot(sprintf('Unsupported export version: %s', json_encode($data['version'] ?? null)));
        }
        if (($data['service'] ?? null) !== $expectedService) {
            throw new InvalidSnapshot(sprintf('Export belongs to service "%s", expected "%s"', (string) json_encode($data['service'] ?? null), $expectedService));
        }

        $rawDate = $data['exportedAt'] ?? null;
        $format = 'Y-m-d\TH:i:s\Z';
        $exportedAt = is_string($rawDate) && !str_contains($rawDate, "\0")
            ? \DateTimeImmutable::createFromFormat('!' . $format, $rawDate, new \DateTimeZone('UTC'))
            : false;
        if ($exportedAt === false || $exportedAt->format($format) !== $rawDate) {
            throw new InvalidSnapshot('Field exportedAt is not a UTC timestamp');
        }

        $tables = $data['tables'] ?? null;
        if (!is_array($tables)) {
            throw new InvalidSnapshot('Field tables is missing');
        }
        foreach ($tables as $table => $rows) {
            if (!is_string($table) || !is_array($rows) || !array_is_list($rows)) {
                throw new InvalidSnapshot(sprintf('Table "%s" must be a list of rows', $table));
            }
            foreach ($rows as $row) {
                if (!is_array($row) || ($row !== [] && array_is_list($row))) {
                    throw new InvalidSnapshot(sprintf('Table "%s" contains a row that is not an object', $table));
                }
                foreach ($row as $value) {
                    if (!is_scalar($value) && $value !== null) {
                        throw new InvalidSnapshot(sprintf('Table "%s" contains a nested value', $table));
                    }
                }
            }
        }

        return new self($expectedService, $exportedAt, $tables);
    }
}
