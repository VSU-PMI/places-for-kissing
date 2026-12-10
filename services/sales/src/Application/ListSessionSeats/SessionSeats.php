<?php

declare(strict_types=1);

namespace App\Application\ListSessionSeats;

use App\Domain\Booking\BookingStatus;
use App\Domain\Session\Session;

final readonly class SessionSeats
{
    /**
     * @param array<string, BookingStatus> $occupied
     */
    public function __construct(
        public Session $session,
        public array $occupied,
    ) {
    }
}
