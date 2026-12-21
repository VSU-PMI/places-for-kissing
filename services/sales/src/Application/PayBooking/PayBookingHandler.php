<?php

declare(strict_types=1);

namespace App\Application\PayBooking;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingCancelled;
use App\Domain\Booking\BookingExpired;
use App\Domain\Booking\BookingNotFound;
use App\Domain\Booking\BookingRepository;
use App\Domain\Booking\BookingStatus;
use App\Domain\Session\SessionAlreadyStarted;
use App\Domain\Session\SessionProvider;
use Symfony\Component\Uid\Uuid;

final readonly class PayBookingHandler
{
    public function __construct(
        private BookingRepository $bookings,
        private SessionProvider $sessions,
    ) {
    }

    /**
     * @throws BookingNotFound
     * @throws BookingCancelled
     * @throws BookingExpired
     * @throws SessionAlreadyStarted
     */
    public function __invoke(PayBooking $command): Booking
    {
        if (!Uuid::isValid($command->bookingId)) {
            throw new BookingNotFound();
        }
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return $this->bookings->modify(Uuid::fromString($command->bookingId), function (Booking $booking) use ($command, $now): void {
            if ($command->ownerId !== null && !$booking->userId()->equals($command->ownerId)) {
                throw new BookingNotFound();
            }

            // Оплатить бронь на уже начавшийся сеанс нельзя; оплаченную проверять незачем.
            if ($booking->status() === BookingStatus::Held) {
                $session = $this->sessions->find($booking->sessionId());
                if ($session !== null && $session->hasStarted($now)) {
                    throw new SessionAlreadyStarted();
                }
            }

            $booking->pay($now);
        });
    }
}
