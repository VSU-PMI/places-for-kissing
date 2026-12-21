<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Backup;

use App\Domain\Film\AgeRating;
use App\Domain\Film\Film;
use App\Domain\Genre\Genre;
use App\Domain\Person\Person;
use App\Infrastructure\Backup\DatabaseBackup;
use App\Infrastructure\Doctrine\DoctrineFilmRepository;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Uid\Uuid;

final class BackupCommandsTest extends KernelTestCase
{
    private string $dir;
    private Connection $connection;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->connection = self::getContainer()->get(Connection::class);
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->connection->executeStatement('TRUNCATE ' . implode(', ', DatabaseBackup::TABLES) . ' CASCADE');
        $this->dir = sys_get_temp_dir() . '/catalog-backup-' . bin2hex(random_bytes(4));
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
        $this->createCatalog();

        $export = $this->runCommand('app:export', ['--dir' => $this->dir]);

        self::assertSame(0, $export->getStatusCode(), $export->getDisplay());
        self::assertFileExists($this->exportedFile());
        $data = json_decode((string) file_get_contents($this->exportedFile()), true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('cinema-export', $data['format']);
        self::assertSame('catalog', $data['service']);
        self::assertCount(2, $data['tables']['genre']);
        self::assertCount(3, $data['tables']['person']);
        self::assertCount(2, $data['tables']['film']);
        self::assertNotEmpty($data['tables']['film_genre']);
        self::assertNotEmpty($data['tables']['film_person']);
    }

    public function testRestoreBringsDataBackToExportedState(): void
    {
        $this->createCatalog();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $before = $this->tables();

        $this->connection->executeStatement('TRUNCATE ' . implode(', ', DatabaseBackup::TABLES) . ' CASCADE');
        $restore = $this->runCommand('app:restore', ['file' => $this->exportedFile()]);

        self::assertSame(0, $restore->getStatusCode(), $restore->getDisplay());
        self::assertSame($before, $this->tables());
    }

    public function testRestoredGenreNamesStayUnique(): void
    {
        $this->createCatalog();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $this->connection->executeStatement('TRUNCATE ' . implode(', ', DatabaseBackup::TABLES) . ' CASCADE');
        $this->runCommand('app:restore', ['file' => $this->exportedFile()]);

        // Уникальность имён жанров переживает восстановление: повтор того же имени отвергается.
        $this->expectException(UniqueConstraintViolationException::class);
        $this->connection->executeStatement(
            'INSERT INTO genre (id, name) SELECT gen_random_uuid(), name FROM genre LIMIT 1',
        );
    }

    public function testRestoreRefusesNonEmptyDatabaseWithoutReplace(): void
    {
        $this->createCatalog();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $before = $this->tables();

        $restore = $this->runCommand('app:restore', ['file' => $this->exportedFile()]);

        self::assertSame(1, $restore->getStatusCode());
        self::assertStringContainsString('--replace', $restore->getDisplay());
        self::assertSame($before, $this->tables());
    }

    public function testReplaceOverwritesChangesMadeAfterExport(): void
    {
        $this->createCatalog();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $before = $this->tables();

        $this->connection->executeStatement("UPDATE film SET status = 'withdrawn'");
        $this->connection->executeStatement('DELETE FROM film_person');
        $restore = $this->runCommand('app:restore', ['file' => $this->exportedFile(), '--replace' => true]);

        self::assertSame(0, $restore->getStatusCode(), $restore->getDisplay());
        self::assertSame($before, $this->tables());
    }

    public function testBrokenFileChangesNothing(): void
    {
        $this->createCatalog();
        $before = $this->tables();
        mkdir($this->dir);
        file_put_contents($this->dir . '/broken.json', '{"format":"cinema-export"');

        $restore = $this->runCommand('app:restore', ['file' => $this->dir . '/broken.json', '--replace' => true]);

        self::assertSame(1, $restore->getStatusCode());
        self::assertSame($before, $this->tables());
    }

    public function testFailedRestoreRollsBackEverything(): void
    {
        $this->createCatalog();
        $this->runCommand('app:export', ['--dir' => $this->dir]);
        $before = $this->tables();
        $data = json_decode((string) file_get_contents($this->exportedFile()), true, flags: \JSON_THROW_ON_ERROR);
        // Участник со ссылкой на несуществующего человека: база отклонит film_person после того,
        // как genre, person и film уже вставлены — вся транзакция откатывается.
        $data['tables']['film_person'][0]['person_id'] = Uuid::v7()->toRfc4122();
        file_put_contents($this->dir . '/bad.json', json_encode($data, \JSON_THROW_ON_ERROR));

        $restore = $this->runCommand('app:restore', ['file' => $this->dir . '/bad.json', '--replace' => true]);

        self::assertSame(1, $restore->getStatusCode());
        self::assertStringContainsString('ничего не изменено', $restore->getDisplay());
        self::assertSame($before, $this->tables());
    }

    /**
     * Страховка от забытой таблицы: выгрузка должна охватывать все таблицы схемы, а не только сущности.
     * У catalog film_genre — связующая таблица без своей сущности, поэтому сверяемся со схемой базы,
     * а не со списком сущностей Doctrine.
     */
    public function testRestoreAcceptsExportMadeBeforeAudit(): void
    {
        $this->createCatalog();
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
        $tables = $this->connection->fetchFirstColumn(
            "SELECT table_name FROM information_schema.tables
             WHERE table_schema = current_schema() AND table_type = 'BASE TABLE'
               AND table_name <> 'doctrine_migration_versions'",
        );

        self::assertEqualsCanonicalizing(
            $tables,
            DatabaseBackup::TABLES,
            'Новую таблицу нужно добавить в DatabaseBackup::TABLES, иначе она не попадёт в выгрузку',
        );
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
        return $this->dir . '/catalog-' . gmdate('Y-m-d') . '.json';
    }

    /**
     * Содержимое всех таблиц в виде, не зависящем от порядка строк: film_genre не имеет столбца id,
     * поэтому строки каждой таблицы раскладываются по устойчивому порядку их же значений.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    private function tables(): array
    {
        $tables = [];
        foreach (DatabaseBackup::TABLES as $table) {
            $rows = $this->connection->fetchAllAssociative("SELECT * FROM $table");
            usort($rows, static fn (array $a, array $b): int => json_encode($a) <=> json_encode($b));
            $tables[$table] = $rows;
        }

        return $tables;
    }

    /**
     * Два жанра, три человека и два фильма: заполняет все пять таблиц, включая связи.
     */
    private function createCatalog(): void
    {
        $films = new DoctrineFilmRepository($this->entityManager);

        $action = $this->persist(new Genre(Uuid::v7(), 'Боевик'));
        $drama = $this->persist(new Genre(Uuid::v7(), 'Драма'));
        $tarantino = $this->persist(new Person(Uuid::v7(), 'Квентин Тарантино'));
        $thurman = $this->persist(new Person(Uuid::v7(), 'Ума Турман'));
        $liu = $this->persist(new Person(Uuid::v7(), 'Люси Лью'));

        $films->save(new Film(Uuid::v7(), 'Убить Билла', 111, 'Описание', AgeRating::EighteenPlus, [$action, $drama], [$tarantino], [$thurman, $liu]));
        $films->save(new Film(Uuid::v7(), 'Криминальное чтиво', 154, 'Описание', AgeRating::EighteenPlus, [$drama], [$tarantino], [$thurman]));
        $this->entityManager->clear();
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    private function persist(object $entity): object
    {
        $this->entityManager->persist($entity);
        $this->entityManager->flush();

        return $entity;
    }
}
