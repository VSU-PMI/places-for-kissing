<?php

declare(strict_types=1);

namespace App\Domain\Booking;

final class BookingAlreadyPaid extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Booking is already paid');
    }
}
