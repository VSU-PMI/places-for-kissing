<?php

declare(strict_types=1);

namespace App\Domain\Booking;

enum BookingStatus: string
{
    case Held = 'held';
    case Paid = 'paid';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
}
