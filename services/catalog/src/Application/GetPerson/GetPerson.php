<?php

declare(strict_types=1);

namespace App\Application\GetPerson;

final readonly class GetPerson
{
    public function __construct(
        public string $personId,
    ) {
    }
}
