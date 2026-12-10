<?php

declare(strict_types=1);

namespace App\Application\CreateBooking;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\SeatAlreadyTaken;
use App\Domain\Session\SeatNotFound;
use App\Domain\Session\SessionAlreadyStarted;
use App\Domain\Session\SessionNotFound;
use App\Domain\Session\SessionProvider;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Uid\Uuid;

final readonly class CreateBookingHandler
{
    public function __construct(
        private SessionProvider $sessions,
        private BookingRepository $bookings,
        #[Autowire('%app.booking_ttl_minutes%')]
        private int $ttlMinutes,
    ) {
    }

    /**
     * @throws SessionNotFound
     * @throws SessionAlreadyStarted
     * @throws SeatNotFound
     * @throws SeatAlreadyTaken
     */
    public function __invoke(CreateBooking $command): Booking
    {
        $session = $this->sessions->find($command->sessionId) ?? throw new SessionNotFound();

        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        if ($session->hasStarted($now)) {
            throw new SessionAlreadyStarted();
        }

        foreach ($command->seats as $seat) {
            if (!$session->hasSeat($seat)) {
                throw new SeatNotFound();
            }
        }

        $booking = new Booking(
            Uuid::v7(),
            $session->id,
            $command->userId,
            $command->seats,
            $session->price,
            $now,
            $command->paid ? null : $now->modify(sprintf('+%d minutes', $this->ttlMinutes)),
        );
        // Занятость мест здесь не проверяется заранее: это делает база при сохранении.
        $this->bookings->add($booking);

        return $booking;
    }
}
