<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Doctrine;

use Doctrine\Deprecations\Deprecation;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SchemaTest extends KernelTestCase
{
    /**
     * Расхождение попало бы в следующую миграцию, созданную через migrations:diff.
     */
    public function testMappingMatchesMigrations(): void
    {
        // Предупреждение из самого Doctrine SchemaTool, к проекту не относится.
        Deprecation::ignoreDeprecations('https://github.com/doctrine/orm/pull/12780');
        self::bootKernel();
        $em = self::getContainer()->get(EntityManagerInterface::class);

        $sql = (new SchemaTool($em))->getUpdateSchemaSql($em->getMetadataFactory()->getAllMetadata());

        // Таблицу самих миграций команда migrations:diff пропускает, а SchemaTool о ней не знает.
        self::assertSame([], array_values(array_diff($sql, ['DROP TABLE doctrine_migration_versions'])));
    }
}
