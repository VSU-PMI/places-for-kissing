<?php

declare(strict_types=1);

namespace App\Domain\Booking;

final class SeatAlreadyTaken extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Seat is already taken');
    }
}
