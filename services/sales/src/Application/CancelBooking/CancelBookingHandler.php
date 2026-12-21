<?php

declare(strict_types=1);

namespace App\Application\CancelBooking;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingAlreadyPaid;
use App\Domain\Booking\BookingNotFound;
use App\Domain\Booking\BookingRepository;
use Symfony\Component\Uid\Uuid;

final readonly class CancelBookingHandler
{
    public function __construct(
        private BookingRepository $bookings,
    ) {
    }

    /**
     * @throws BookingNotFound
     * @throws BookingAlreadyPaid
     */
    public function __invoke(CancelBooking $command): void
    {
        if (!Uuid::isValid($command->bookingId)) {
            throw new BookingNotFound();
        }

        $this->bookings->modify(Uuid::fromString($command->bookingId), static function (Booking $booking) use ($command): void {
            if ($command->ownerId !== null && !$booking->userId()->equals($command->ownerId)) {
                throw new BookingNotFound();
            }

            $booking->cancel();
        });
    }
}
