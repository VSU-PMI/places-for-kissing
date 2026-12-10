<?php

declare(strict_types=1);

namespace App\Application\FindBookingByCode;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingRepository;

final readonly class FindBookingByCodeHandler
{
    public function __construct(
        private BookingRepository $bookings,
    ) {
    }

    public function __invoke(string $code): ?Booking
    {
        // Зритель может назвать код маленькими буквами.
        return $this->bookings->findByCode(strtoupper(trim($code)));
    }
}
