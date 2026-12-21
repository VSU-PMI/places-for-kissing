<?php

declare(strict_types=1);

namespace App\Domain\Session;

final class SeatNotFound extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Seat does not exist in this hall');
    }
}
