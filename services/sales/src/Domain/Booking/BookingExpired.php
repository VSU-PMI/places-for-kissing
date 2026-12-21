<?php

declare(strict_types=1);

namespace App\Domain\Booking;

final class BookingExpired extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Booking has expired');
    }
}
