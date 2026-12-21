<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Дата создания записи (п. 6 ТЗ).
 * Значения пишут триггеры базы, поэтому Doctrine эти поля только читает.
 */
trait AuditCreatedAt
{
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: false, insertable: false, updatable: false, options: ['default' => 'now()'])]
    private ?\DateTimeImmutable $createdAt = null;
}
