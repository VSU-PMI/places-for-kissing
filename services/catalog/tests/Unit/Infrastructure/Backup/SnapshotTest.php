<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Backup;

use App\Infrastructure\Backup\InvalidSnapshot;
use App\Infrastructure\Backup\Snapshot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SnapshotTest extends TestCase
{
    public function testSurvivesRoundTripThroughJson(): void
    {
        $tables = [
            'genre' => [['id' => 'a', 'name' => 'Боевик']],
            'person' => [['id' => 'b', 'name' => 'Квентин Тарантино']],
            'film' => [['id' => 'c', 'title' => 'Убить Билла', 'duration_minutes' => 111, 'status' => 'in_rotation']],
        ];
        $snapshot = new Snapshot('catalog', new \DateTimeImmutable('2026-12-10 12:00:00+03:00'), $tables);

        $restored = Snapshot::fromJson($snapshot->toJson(), 'catalog');

        self::assertSame($tables, $restored->tables);
        self::assertSame('2026-12-10T09:00:00+00:00', $restored->exportedAt->format('c'));
    }

    public function testFileKeepsCyrillicReadable(): void
    {
        $json = (new Snapshot('catalog', new \DateTimeImmutable(), ['genre' => [['name' => 'Боевик']]]))->toJson();

        self::assertStringContainsString('Боевик', $json);
    }

    public function testEmptyTablesAreWrittenAsObject(): void
    {
        $json = (new Snapshot('catalog', new \DateTimeImmutable(), []))->toJson();

        self::assertStringContainsString('"tables": {}', $json);
        self::assertSame([], Snapshot::fromJson($json, 'catalog')->tables);
    }

    #[DataProvider('brokenFiles')]
    public function testRejectsFileThatIsNotAnExportOfThisService(string $json): void
    {
        $this->expectException(InvalidSnapshot::class);

        Snapshot::fromJson($json, 'catalog');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function brokenFiles(): iterable
    {
        $header = '"format":"cinema-export","version":1,"service":"catalog","exportedAt":"2026-12-10T09:00:00Z"';

        yield 'not json' => ['{'];
        yield 'json array' => ['[]'];
        yield 'other format' => ['{"format":"other","version":1}'];
        yield 'other version' => ['{"format":"cinema-export","version":2,"service":"catalog","exportedAt":"2026-12-10T09:00:00Z","tables":{}}'];
        yield 'other service' => ['{"format":"cinema-export","version":1,"service":"sales","exportedAt":"2026-12-10T09:00:00Z","tables":{}}'];
        yield 'bad date' => ['{"format":"cinema-export","version":1,"service":"catalog","exportedAt":"yesterday-ish","tables":{}}'];
        yield 'no date' => ['{"format":"cinema-export","version":1,"service":"catalog","tables":{}}'];
        yield 'empty date' => ['{"format":"cinema-export","version":1,"service":"catalog","exportedAt":"","tables":{}}'];
        yield 'date not a string' => ['{"format":"cinema-export","version":1,"service":"catalog","exportedAt":20261210,"tables":{}}'];
        yield 'date with offset instead of Z' => ['{"format":"cinema-export","version":1,"service":"catalog","exportedAt":"2026-12-10T12:00:00+03:00","tables":{}}'];
        yield 'date without time zone' => ['{"format":"cinema-export","version":1,"service":"catalog","exportedAt":"2026-12-10T09:00:00","tables":{}}'];
        yield 'impossible date' => ['{"format":"cinema-export","version":1,"service":"catalog","exportedAt":"2026-02-31T09:00:00Z","tables":{}}'];
        yield 'no tables' => ['{' . $header . '}'];
        yield 'rows not a list' => ['{' . $header . ',"tables":{"t":{"a":1}}}'];
        yield 'row not an object' => ['{' . $header . ',"tables":{"t":[[1,2]]}}'];
        yield 'nested value' => ['{' . $header . ',"tables":{"t":[{"a":{"b":1}}]}}'];
    }
}
