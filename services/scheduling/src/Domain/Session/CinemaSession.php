<?php

declare(strict_types=1);

namespace App\Domain\Session;

use App\Domain\Audit\AuditCreatedAt;
use App\Domain\Audit\AuditFields;
use App\Domain\Hall\Hall;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Table(name: 'cinema_session')]
#[ORM\Index(name: 'idx_session_starts_at', columns: ['starts_at'])]
#[ORM\Index(name: 'idx_session_hall_time', columns: ['hall_id', 'starts_at', 'ends_at'])]
class CinemaSession
{
    use AuditFields;
    use AuditCreatedAt;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $filmId;
    #[ORM\ManyToOne(targetEntity: Hall::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'RESTRICT')]
    private Hall $hall;
    // Тип с часовым поясом: DATETIME_IMMUTABLE записал бы 18:00+03:00 как 18:00 UTC.
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $startsAt;
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $endsAt;
    #[ORM\Column]
    private int $price;

    public function __construct(Uuid $id, Uuid $filmId, Hall $hall, \DateTimeImmutable $startsAt, \DateTimeImmutable $endsAt, int $price)
    {
        $this->id = $id;
        $this->filmId = $filmId;
        $this->hall = $hall;
        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
        $this->price = $price;
    }

    /**
     * Равные значения не заменяются: новый объект с тем же значением Doctrine сочла бы изменением,
     * и у сеанса без причины сменился бы последний редактор.
     */
    public function change(Uuid $filmId, Hall $hall, \DateTimeImmutable $startsAt, \DateTimeImmutable $endsAt, int $price): void
    {
        $this->filmId = $this->filmId->equals($filmId) ? $this->filmId : $filmId;
        $this->hall = $hall;
        $this->startsAt = $this->startsAt == $startsAt ? $this->startsAt : $startsAt;
        $this->endsAt = $this->endsAt == $endsAt ? $this->endsAt : $endsAt;
        $this->price = $price;
    }

    public function hasStarted(\DateTimeImmutable $now): bool
    {
        return $this->startsAt <= $now;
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
        return $this->hall->id();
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
