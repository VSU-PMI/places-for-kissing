<?php

declare(strict_types=1);

namespace App\Domain\Booking;

final class TicketNotFound extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Ticket not found');
    }
}
