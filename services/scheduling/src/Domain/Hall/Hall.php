<?php

declare(strict_types=1);

namespace App\Domain\Hall;

use App\Domain\Audit\AuditCreatedAt;
use App\Domain\Audit\AuditFields;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'hall')]
class Hall
{
    use AuditFields;
    use AuditCreatedAt;

    public const int NAME_MAX_LENGTH = 100;
    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;
    #[ORM\Column(length: self::NAME_MAX_LENGTH)]
    private string $name;
    #[ORM\Column(length: 8, enumType: HallStatus::class)]
    private HallStatus $status;
    /** @var list<int> */
    #[ORM\Column(type: 'json')]
    private array $rows;

    /** @param list<int> $rows */
    public function __construct(Uuid $id, string $name, array $rows)
    {
        $this->id = $id;
        $this->name = $name;
        $this->rows = $rows;
        $this->status = HallStatus::Active;
    }

    public function retire(): void
    {
        $this->status = HallStatus::Retired;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function status(): HallStatus
    {
        return $this->status;
    }

    /** @return list<int> */
    public function rows(): array
    {
        return $this->rows;
    }
}
