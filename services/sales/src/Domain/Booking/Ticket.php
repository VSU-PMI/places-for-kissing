<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Audit\AuditCreatedAt;
use App\Domain\Audit\AuditFields;
use App\Domain\Session\Seat;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Одно место в брони. Пока released = false, место занято: частичный уникальный индекс
 * не даёт базе записать то же место сеанса второй раз.
 */
#[ORM\Entity]
#[ORM\Table(name: 'ticket')]
#[ORM\UniqueConstraint(
    name: self::ACTIVE_SEAT_INDEX,
    columns: ['session_id', 'seat_row', 'seat_number'],
    options: ['where' => '(released = false)'],
)]
class Ticket
{
    use AuditFields;
    use AuditCreatedAt;

    public const string ACTIVE_SEAT_INDEX = 'uniq_ticket_active_seat';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\ManyToOne(targetEntity: Booking::class, inversedBy: 'tickets')]
    #[ORM\JoinColumn(nullable: false)]
    private Booking $booking;

    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $sessionId;

    #[ORM\Column(name: 'seat_row')]
    private int $row;

    #[ORM\Column(name: 'seat_number')]
    private int $number;

    /** Цена в копейках на момент брони. */
    #[ORM\Column]
    private int $price;

    #[ORM\Column]
    private bool $released = false;

    public function __construct(Uuid $id, Booking $booking, Uuid $sessionId, Seat $seat, int $price)
    {
        $this->id = $id;
        $this->booking = $booking;
        $this->sessionId = $sessionId;
        $this->row = $seat->row;
        $this->number = $seat->number;
        $this->price = $price;
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    /**
     * Освобождает место: оно снова может быть продано.
     */
    public function release(): void
    {
        $this->released = true;
    }

    public function row(): int
    {
        return $this->row;
    }

    public function number(): int
    {
        return $this->number;
    }

    public function price(): int
    {
        return $this->price;
    }
}
