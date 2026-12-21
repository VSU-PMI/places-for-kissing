<?php

declare(strict_types=1);

namespace App\Application\GetBooking;

use Symfony\Component\Uid\Uuid;

final readonly class GetBooking
{
    /**
     * @param Uuid|null $ownerId null у кассира: он видит любую бронь; зритель только свою
     */
    public function __construct(
        public string $bookingId,
        public ?Uuid $ownerId,
    ) {
    }
}
