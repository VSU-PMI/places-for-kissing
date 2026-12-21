<?php

declare(strict_types=1);

namespace App\Application\FindBookings;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingRepository;

final readonly class FindBookingsHandler
{
    public function __construct(
        private BookingRepository $bookings,
    ) {
    }

    /**
     * @return list<Booking> найденная по коду бронь или все брони владельца, новые сверху
     */
    public function __invoke(FindBookings $query): array
    {
        if ($query->code === null) {
            if ($query->ownerId === null) {
                throw new \LogicException('Without a code bookings are listed only for their owner');
            }

            return $this->bookings->findByUser($query->ownerId);
        }

        // Зритель может назвать код маленькими буквами.
        $booking = $this->bookings->findByCode(strtoupper(trim($query->code)));
        // Чужая бронь для зрителя то же самое, что несуществующая.
        if ($booking === null || ($query->ownerId !== null && !$booking->userId()->equals($query->ownerId))) {
            return [];
        }

        return [$booking];
    }
}
