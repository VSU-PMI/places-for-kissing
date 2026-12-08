<?php

declare(strict_types=1);

namespace App\Application\GetFilm;

final readonly class GetFilm
{
    public function __construct(
        public string $filmId,
    ) {
    }
}
