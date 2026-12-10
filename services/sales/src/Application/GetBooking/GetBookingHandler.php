<?php

declare(strict_types=1);

namespace App\Application\GetBooking;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingNotFound;
use App\Domain\Booking\BookingRepository;
use Symfony\Component\Uid\Uuid;

final readonly class GetBookingHandler
{
    public function __construct(
        private BookingRepository $bookings,
    ) {
    }

    /**
     * @throws BookingNotFound чужая бронь для зрителя то же самое, что несуществующая
     */
    public function __invoke(GetBooking $command): Booking
    {
        $booking = Uuid::isValid($command->bookingId) ? $this->bookings->find(Uuid::fromString($command->bookingId)) : null;
        if ($booking === null || ($command->ownerId !== null && !$booking->userId()->equals($command->ownerId))) {
            throw new BookingNotFound();
        }

        return $booking;
    }
}
