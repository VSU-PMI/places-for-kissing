<?php

declare(strict_types=1);

namespace App\Application\CancelBooking;

use Symfony\Component\Uid\Uuid;

final readonly class CancelBooking
{
    /**
     * @param Uuid|null $ownerId null у кассира: он отменяет любую бронь; зритель только свою
     */
    public function __construct(
        public string $bookingId,
        public ?Uuid $ownerId,
    ) {
    }
}
