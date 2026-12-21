<?php

declare(strict_types=1);

namespace App\Application\CreateBooking;

use App\Domain\Session\Seat;
use Symfony\Component\Uid\Uuid;

final readonly class CreateBooking
{
    /**
     * @param non-empty-list<Seat> $seats без повторов
     * @param bool                 $paid  true: продажа в кассе, места сразу проданы, без временной брони
     */
    public function __construct(
        public Uuid $userId,
        public Uuid $sessionId,
        public array $seats,
        public bool $paid = false,
    ) {
    }
}
