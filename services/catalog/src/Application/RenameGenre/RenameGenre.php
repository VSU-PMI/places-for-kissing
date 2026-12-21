<?php

declare(strict_types=1);

namespace App\Application\RenameGenre;

final readonly class RenameGenre
{
    public function __construct(
        public string $genreId,
        public string $name,
    ) {
    }
}
