<?php

declare(strict_types=1);

namespace App\Application\CreatePerson;

final readonly class CreatePerson
{
    public function __construct(
        public string $name,
    ) {
    }
}
