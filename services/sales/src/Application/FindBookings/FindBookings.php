<?php

declare(strict_types=1);

namespace App\Application\FindBookings;

use Symfony\Component\Uid\Uuid;

final readonly class FindBookings
{
    /**
     * @param string|null $code    код брони; без него — все брони владельца
     * @param Uuid|null   $ownerId null у кассира: он ищет любую бронь, но только по коду; зритель видит только свои
     */
    public function __construct(
        public ?string $code,
        public ?Uuid $ownerId,
    ) {
    }
}
