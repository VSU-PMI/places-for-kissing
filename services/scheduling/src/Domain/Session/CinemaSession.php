<?php

declare(strict_types=1);

namespace App\Domain\Session;

use App\Domain\Audit\AuditCreatedAt;
use App\Domain\Audit\AuditFields;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'cinema_session')]
class CinemaSession
{
    use AuditFields;
    use AuditCreatedAt;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $filmId;
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $hallId;
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, columnDefinition: 'TIMESTAMP(0) WITH TIME ZONE')]
    private \DateTimeImmutable $startsAt;
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, columnDefinition: 'TIMESTAMP(0) WITH TIME ZONE')]
    private \DateTimeImmutable $endsAt;
    #[ORM\Column]
    private int $price;

    public function __construct(Uuid $id, Uuid $filmId, Uuid $hallId, \DateTimeImmutable $startsAt, \DateTimeImmutable $endsAt, int $price)
    {
        $this->id = $id;
        $this->filmId = $filmId;
        $this->hallId = $hallId;
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
        $this->price = $price;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function filmId(): Uuid
    {
        return $this->filmId;
    }

    public function hallId(): Uuid
    {
        return $this->hallId;
    }

    public function startsAt(): \DateTimeImmutable
    {
        return $this->startsAt;
    }

    public function endsAt(): \DateTimeImmutable
    {
        return $this->endsAt;
    }

    public function price(): int
    {
        return $this->price;
    }
}
