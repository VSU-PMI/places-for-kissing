<?php

declare(strict_types=1);

namespace App\Application\DeleteGenre;

final readonly class DeleteGenre
{
    public function __construct(
        public string $genreId,
    ) {
    }
}
