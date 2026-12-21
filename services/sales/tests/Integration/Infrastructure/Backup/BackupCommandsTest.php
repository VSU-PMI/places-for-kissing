<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Backup;

use App\Domain\Booking\Booking;
use App\Domain\Session\Seat;
use App\Infrastructure\Backup\DatabaseBackup;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\Uuid;

final class BackupCommandsTest extends KernelTestCase
{
    private string $dir;
    private Connection $connection;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection = self::getContainer()->get(Connection::class);
        $this->connection->executeStatement('TRUNCATE ' . implode(', ', DatabaseBackup::TABLES) . ' CASCADE');
        $this->dir = sys_get_temp_dir() . '/sales-backup-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*') ?: []);
        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
        parent::tearDown();
    }

    public function testExportWritesFileNamedAfterServiceAndDate(): void
    {
        $this->createBookings();

        $export = $this->runCommand('app:export', ['--dir' => $this->dir]);

        self::assertSame(0, $export->getStatusCode(), $export->getDisplay());
        $file = $this->dir . '/sales-' . gmdate('Y-m-d') . '.json';
        self::assertFileExists($file);
        $data = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('cinema-export', $data['format']);
        self::assertCount(2, $data['tables']['booking']);
        self::assertCount(3, $data['tables']['ticket']);
    }

    public function testRestoreBringsDataBackToExportedState(): void
    {
        $this->createBookings();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $before = $this->tables();

        $this->connection->executeStatement('TRUNCATE ticket, booking, audit_log CASCADE');
        $restore = $this->runCommand('app:restore', ['file' => $this->exportedFile()]);

        self::assertSame(0, $restore->getStatusCode(), $restore->getDisplay());
        self::assertSame($before, $this->tables());
    }

    public function testRestoredSeatsStayProtectedFromDoubleSale(): void
    {
        $this->createBookings();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $this->connection->executeStatement('TRUNCATE ticket, booking, audit_log CASCADE');
        $this->runCommand('app:restore', ['file' => $this->exportedFile()]);

        $this->expectException(\Doctrine\DBAL\Exception\UniqueConstraintViolationException::class);
        $this->connection->executeStatement(
            'INSERT INTO ticket (id, booking_id, session_id, seat_row, seat_number, price, released)
             SELECT gen_random_uuid(), booking_id, session_id, seat_row, seat_number, price, false FROM ticket WHERE released = false LIMIT 1',
        );
    }

    public function testRestoreRefusesNonEmptyDatabaseWithoutReplace(): void
    {
        $this->createBookings();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $before = $this->tables();

        $restore = $this->runCommand('app:restore', ['file' => $this->exportedFile()]);

        self::assertSame(1, $restore->getStatusCode());
        self::assertStringContainsString('--replace', $restore->getDisplay());
        self::assertSame($before, $this->tables());
    }

    public function testReplaceOverwritesChangesMadeAfterExport(): void
    {
        $this->createBookings();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $before = $this->tables();

        $this->connection->executeStatement("UPDATE booking SET status = 'cancelled'");
        $this->connection->executeStatement('DELETE FROM ticket WHERE seat_number = 1');
        $restore = $this->runCommand('app:restore', ['file' => $this->exportedFile(), '--replace' => true]);

        self::assertSame(0, $restore->getStatusCode(), $restore->getDisplay());
        self::assertSame($before, $this->tables());
    }

    public function testBrokenFileChangesNothing(): void
    {
        $this->createBookings();
        $before = $this->tables();
        mkdir($this->dir);
        file_put_contents($this->dir . '/broken.json', '{"format":"cinema-export"');

        $restore = $this->runCommand('app:restore', ['file' => $this->dir . '/broken.json', '--replace' => true]);

        self::assertSame(1, $restore->getStatusCode());
        self::assertSame($before, $this->tables());
    }

    public function testFailedRestoreRollsBackEverything(): void
    {
        $this->createBookings();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $before = $this->tables();
        $data = json_decode((string) file_get_contents($this->exportedFile()), true, flags: \JSON_THROW_ON_ERROR);
        // Билет со ссылкой на несуществующую бронь: база отклонит его после того, как бронь уже вставлена.
        $data['tables']['ticket'][0]['booking_id'] = Uuid::v7()->toRfc4122();
        file_put_contents($this->dir . '/bad.json', json_encode($data, \JSON_THROW_ON_ERROR));

        $restore = $this->runCommand('app:restore', ['file' => $this->dir . '/bad.json', '--replace' => true]);

        self::assertSame(1, $restore->getStatusCode());
        self::assertStringContainsString('ничего не изменено', $restore->getDisplay());
        self::assertSame($before, $this->tables());
    }

    public function testRestoreAcceptsExportMadeBeforeAudit(): void
    {
        $this->createBookings();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $file = $this->exportedFile();
        $data = json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR);
        unset($data['tables']['audit_log']);
        foreach ($data['tables'] as &$rows) {
            foreach ($rows as &$row) {
                unset($row['created_by'], $row['updated_by'], $row['updated_at']);
            }
        }
        unset($rows, $row);
        file_put_contents($file, json_encode($data, \JSON_THROW_ON_ERROR));

        $restore = $this->runCommand('app:restore', ['file' => $file, '--replace' => true]);

        self::assertSame(0, $restore->getStatusCode(), $restore->getDisplay());
        self::assertSame(0, (int) $this->connection->fetchOne('SELECT count(*) FROM audit_log'));
    }

    public function testExportCoversEveryTableOfTheService(): void
    {
        $mapped = array_map(
            static fn (ClassMetadata $metadata): string => $metadata->getTableName(),
            self::getContainer()->get(EntityManagerInterface::class)->getMetadataFactory()->getAllMetadata(),
        );

        self::assertEqualsCanonicalizing([...$mapped, 'audit_log'], DatabaseBackup::TABLES, 'Новую таблицу нужно добавить в DatabaseBackup::TABLES');
    }

    /**
     * @param array<string, mixed> $options
     */
    private function runCommand(string $name, array $options): CommandTester
    {
        $tester = new CommandTester((new Application(self::$kernel))->find($name));
        $tester->execute($options);

        return $tester;
    }

    private function exportedFile(): string
    {
        return $this->dir . '/sales-' . gmdate('Y-m-d') . '.json';
    }

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    private function tables(): array
    {
        $tables = [];
        foreach (DatabaseBackup::TABLES as $table) {
            $tables[$table] = $this->connection->fetchAllAssociative("SELECT * FROM $table ORDER BY id");
        }

        return $tables;
    }

    /**
     * Оплаченная бронь с двумя местами и бронь с одним местом.
     */
    private function createBookings(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $session = Uuid::v7();

        $entityManager->persist(new Booking(Uuid::v7(), $session, Uuid::v7(), [new Seat(1, 1), new Seat(1, 2)], 45000, $now, null));
        $entityManager->persist(new Booking(Uuid::v7(), $session, Uuid::v7(), [new Seat(2, 1)], 45000, $now, $now->modify('+15 minutes')));
        $entityManager->flush();
    }
}
