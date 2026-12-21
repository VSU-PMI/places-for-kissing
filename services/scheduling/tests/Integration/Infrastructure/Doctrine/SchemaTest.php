<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Doctrine;

use Doctrine\Deprecations\Deprecation;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SchemaTest extends KernelTestCase
{
    public function testSchemaDiffDoesNotDropAudit(): void
    {
        // Предупреждение из самого Doctrine SchemaTool, к проекту не относится.
        Deprecation::ignoreDeprecations('https://github.com/doctrine/orm/pull/12780');
        self::bootKernel();
        $em = self::getContainer()->get(EntityManagerInterface::class);

        $sql = implode("\n", (new SchemaTool($em))->getUpdateSchemaSql($em->getMetadataFactory()->getAllMetadata()));

        self::assertDoesNotMatchRegularExpression('/audit_log|created_by|updated_by|created_at|updated_at/', $sql);
    }
}
