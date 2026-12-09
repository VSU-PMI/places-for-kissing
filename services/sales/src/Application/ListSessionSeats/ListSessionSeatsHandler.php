<?php

declare(strict_types=1);

namespace App\Application\ListSessionSeats;

use App\Domain\Booking\BookingRepository;
use App\Domain\Session\SessionNotFound;
use App\Domain\Session\SessionProvider;
use Symfony\Component\Uid\Uuid;

final readonly class ListSessionSeatsHandler
{
    public function __construct(
        private SessionProvider $sessions,
        private BookingRepository $bookings,
    ) {
    }

    /**
     * @throws SessionNotFound
     */
    public function __invoke(string $sessionId): SessionSeats
    {
        $session = Uuid::isValid($sessionId) ? $this->sessions->find(Uuid::fromString($sessionId)) : null;
        if ($session === null) {
            throw new SessionNotFound();
        }

        return new SessionSeats($session, $this->bookings->occupiedSeats($session->id, new \DateTimeImmutable()));
    }
}
