<?php

declare(strict_types=1);

namespace App\Application\DeletePerson;

final readonly class DeletePerson
{
    public function __construct(
        public string $personId,
    ) {
    }
}
