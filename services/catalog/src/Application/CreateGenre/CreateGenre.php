<?php

declare(strict_types=1);

namespace App\Application\CreateGenre;

final readonly class CreateGenre
{
    public function __construct(
        public string $name,
    ) {
    }
}
