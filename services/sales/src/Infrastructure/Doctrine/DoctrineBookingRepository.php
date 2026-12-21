<?php

declare(strict_types=1);

namespace App\Infrastructure\Doctrine;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingNotFound;
use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\BookingStatus;
use App\Domain\Booking\SeatAlreadyTaken;
use App\Domain\Booking\Ticket;
use App\Domain\Session\Seat;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineBookingRepository implements BookingRepository
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function add(Booking $booking): void
    {
        try {
            $this->entityManager->wrapInTransaction(function () use ($booking): void {
                $this->releaseExpired($booking->sessionId(), $booking->createdAt());
                $this->entityManager->persist($booking);
            });
        } catch (UniqueConstraintViolationException $exception) {
            if (!str_contains($exception->getMessage(), Ticket::ACTIVE_SEAT_INDEX)) {
                throw $exception;
            }

            throw new SeatAlreadyTaken();
        }
    }

    public function find(Uuid $id): ?Booking
    {
        return $this->entityManager->find(Booking::class, $id);
    }

    public function findByCode(string $code): ?Booking
    {
        return $this->entityManager->getRepository(Booking::class)->findOneBy(['code' => $code]);
    }

    public function findByUser(Uuid $userId): array
    {
        // Время создания хранится с точностью до секунды; при равном времени порядок задаёт id (UUID v7 растёт со временем).
        return array_values($this->entityManager->getRepository(Booking::class)
            ->findBy(['userId' => $userId], ['createdAt' => 'DESC', 'id' => 'DESC']));
    }

    public function modify(Uuid $id, callable $change): Booking
    {
        return $this->entityManager->wrapInTransaction(function () use ($id, $change): Booking {
            $booking = $this->entityManager->find(Booking::class, $id, LockMode::PESSIMISTIC_WRITE)
                ?? throw new BookingNotFound();
            $change($booking);

            return $booking;
        });
    }

    public function occupiedSeats(Uuid $sessionId, \DateTimeImmutable $now): array
    {
        $rows = $this->entityManager->getConnection()->fetchAllAssociative(
            <<<'SQL'
                SELECT t.seat_row, t.seat_number, b.status
                FROM ticket t
                JOIN booking b ON b.id = t.booking_id
                WHERE t.session_id = :session AND t.released = false
                  AND (b.status = 'paid' OR b.expires_at > :now)
                SQL,
            ['session' => $sessionId->toRfc4122(), 'now' => $now->format(\DATE_ATOM)],
        );

        $occupied = [];
        foreach ($rows as $row) {
            $seat = new Seat((int) $row['seat_row'], (int) $row['seat_number']);
            $occupied[$seat->key()] = BookingStatus::from($row['status']);
        }

        return $occupied;
    }

    private function releaseExpired(Uuid $sessionId, \DateTimeImmutable $now): void
    {
        // Просроченные брони снимает система, а не тот, чей запрос это запустил.
        $this->entityManager->getConnection()->executeQuery("SELECT set_config('audit.as_system', 'on', true)");
        $this->entityManager->getConnection()->executeStatement(
            <<<'SQL'
                WITH expired AS (
                    UPDATE booking SET status = 'expired'
                    WHERE session_id = :session AND status = 'held' AND expires_at <= :now
                    RETURNING id
                )
                UPDATE ticket SET released = true WHERE booking_id IN (SELECT id FROM expired)
                SQL,
            ['session' => $sessionId->toRfc4122(), 'now' => $now->format(\DATE_ATOM)],
        );
        $this->entityManager->getConnection()->executeQuery("SELECT set_config('audit.as_system', 'off', true)");
    }
}
