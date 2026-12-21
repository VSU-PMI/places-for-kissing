<?php

declare(strict_types=1);

namespace App\Application\PayBooking;

use Symfony\Component\Uid\Uuid;

final readonly class PayBooking
{
    /**
     * @param Uuid|null $ownerId null у кассира: он оплачивает любую бронь; зритель только свою
     */
    public function __construct(
        public string $bookingId,
        public ?Uuid $ownerId,
    ) {
    }
}
