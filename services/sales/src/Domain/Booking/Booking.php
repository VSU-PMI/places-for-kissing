<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use App\Domain\Audit\AuditFields;
use App\Domain\Session\Seat;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * Бронь одного или нескольких мест на сеанс. Без срока действия это продажа в кассе.
 */
#[ORM\Entity]
#[ORM\Table(name: 'booking')]
#[ORM\UniqueConstraint(name: 'uniq_booking_code', columns: ['code'])]
#[ORM\Index(name: 'idx_booking_session', columns: ['session_id'])]
#[ORM\Index(name: 'idx_booking_user', columns: ['user_id', 'created_at'])]
class Booking
{
    use AuditFields;

    /** Без похожих символов 0/O и 1/I/L: код диктуют кассиру. */
    private const string CODE_ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    private const int CODE_LENGTH = 6;

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $id;

    #[ORM\Column(length: self::CODE_LENGTH)]
    private string $code;

    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $sessionId;

    #[ORM\Column(type: UuidType::NAME)]
    private Uuid $userId;

    #[ORM\Column(length: 16, enumType: BookingStatus::class)]
    private BookingStatus $status;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $expiresAt;

    #[ORM\Column]
    private int $totalPrice;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Ticket> */
    #[ORM\OneToMany(targetEntity: Ticket::class, mappedBy: 'booking', cascade: ['persist'])]
    private Collection $tickets;

    /**
     * @param non-empty-list<Seat> $seats
     */
    public function __construct(
        Uuid $id,
        Uuid $sessionId,
        Uuid $userId,
        array $seats,
        int $price,
        \DateTimeImmutable $createdAt,
        ?\DateTimeImmutable $expiresAt,
    ) {
        $this->id = $id;
        $this->code = self::generateCode();
        $this->sessionId = $sessionId;
        $this->userId = $userId;
        // Без срока брони место сразу продано (касса).
        $this->status = $expiresAt === null ? BookingStatus::Paid : BookingStatus::Held;
        $this->createdAt = $createdAt;
        $this->expiresAt = $expiresAt;
        $this->totalPrice = $price * count($seats);

        // Единый порядок мест не даёт двум параллельным броням заблокировать друг друга в базе.
        usort($seats, static fn (Seat $a, Seat $b): int => [$a->row, $a->number] <=> [$b->row, $b->number]);

        $this->tickets = new ArrayCollection();
        foreach ($seats as $seat) {
            $this->tickets->add(new Ticket(Uuid::v7(), $this, $sessionId, $seat, $price));
        }
    }

    public function id(): Uuid
    {
        return $this->id;
    }

    public function code(): string
    {
        return $this->code;
    }

    public function userId(): Uuid
    {
        return $this->userId;
    }

    public function sessionId(): Uuid
    {
        return $this->sessionId;
    }

    public function status(): BookingStatus
    {
        return $this->status;
    }

    /**
     * Статус на заданный момент: неоплаченная бронь с истёкшим сроком считается просроченной,
     * даже если запись в базе ещё не обновлена.
     */
    public function effectiveStatus(\DateTimeImmutable $now): BookingStatus
    {
        if ($this->status === BookingStatus::Held && $this->expiresAt <= $now) {
            return BookingStatus::Expired;
        }

        return $this->status;
    }

    /**
     * Оплата. Повторная оплата оплаченной брони ничего не меняет.
     *
     * @throws BookingCancelled
     * @throws BookingExpired
     */
    public function pay(\DateTimeImmutable $now): void
    {
        match ($this->effectiveStatus($now)) {
            BookingStatus::Paid => null,
            BookingStatus::Cancelled => throw new BookingCancelled(),
            BookingStatus::Expired => throw new BookingExpired(),
            BookingStatus::Held => $this->markPaid(),
        };
    }

    /**
     * Отмена неоплаченной брони освобождает места. Повторная отмена ничего не меняет.
     *
     * @throws BookingAlreadyPaid
     */
    public function cancel(): void
    {
        if ($this->status === BookingStatus::Paid) {
            throw new BookingAlreadyPaid();
        }
        if ($this->status !== BookingStatus::Held) {
            return;
        }

        $this->status = BookingStatus::Cancelled;
        foreach ($this->tickets as $ticket) {
            $ticket->release();
        }
    }

    public function expiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function totalPrice(): int
    {
        return $this->totalPrice;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return list<Ticket> */
    public function tickets(): array
    {
        return array_values($this->tickets->toArray());
    }

    private function markPaid(): void
    {
        $this->status = BookingStatus::Paid;
        $this->expiresAt = null;
    }

    private static function generateCode(): string
    {
        $code = '';
        for ($i = 0; $i < self::CODE_LENGTH; ++$i) {
            $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
        }

        return $code;
    }
}
