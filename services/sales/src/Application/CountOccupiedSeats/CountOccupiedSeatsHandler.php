<?php

declare(strict_types=1);

namespace App\Application\CountOccupiedSeats;

use App\Domain\Booking\BookingRepository;
use App\Domain\Session\SessionNotFound;
use Symfony\Component\Uid\Uuid;

/**
 * Считает занятые места только по своей базе. К scheduling не обращается: он сам вызывает эту операцию,
 * и встречный запрос на одном ядре занимал бы все его потоки.
 */
final readonly class CountOccupiedSeatsHandler
{
    public function __construct(
        private BookingRepository $bookings,
    ) {
    }

    /**
     * @throws SessionNotFound если идентификатор не UUID; о существовании сеанса sales не знает
     */
    public function __invoke(string $sessionId): int
    {
        if (!Uuid::isValid($sessionId)) {
            throw new SessionNotFound();
        }

        return count($this->bookings->occupiedSeats(Uuid::fromString($sessionId), new \DateTimeImmutable()));
    }
}
