<?php

declare(strict_types=1);

namespace App\Application\ChangeFilmStatus;

use App\Domain\Film\FilmStatus;

final readonly class ChangeFilmStatus
{
    public function __construct(
        public string $filmId,
        public FilmStatus $status,
    ) {
    }
}
