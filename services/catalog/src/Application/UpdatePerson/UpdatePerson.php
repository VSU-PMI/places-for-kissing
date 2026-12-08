<?php

declare(strict_types=1);

namespace App\Application\UpdatePerson;

final readonly class UpdatePerson
{
    public function __construct(
        public string $personId,
        public string $name,
    ) {
    }
}
