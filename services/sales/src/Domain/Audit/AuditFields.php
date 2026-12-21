<?php

declare(strict_types=1);

namespace App\Domain\Audit;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Автор, последний редактор и дата изменения (п. 6 ТЗ).
 * Значения пишут триггеры базы, поэтому Doctrine эти поля только читает.
 */
trait AuditFields
{
    #[ORM\Column(length: 64, nullable: false, insertable: false, updatable: false, options: ['default' => 'system'])]
    private ?string $createdBy = null;

    #[ORM\Column(length: 64, nullable: false, insertable: false, updatable: false, options: ['default' => 'system'])]
    private ?string $updatedBy = null;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: false, insertable: false, updatable: false, options: ['default' => 'now()'])]
    private ?\DateTimeImmutable $updatedAt = null;
}
