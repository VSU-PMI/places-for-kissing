<?php

declare(strict_types=1);

namespace App\Application\ListFilms;

use App\Domain\Film\FilmStatus;
use Symfony\Component\Uid\Uuid;

/**
 * Фильтры списка; null — фильтр не задан.
 */
final readonly class ListFilms
{
    public function __construct(
        public ?FilmStatus $status = null,
        public ?Uuid $genreId = null,
        public ?Uuid $personId = null,
    ) {
    }
}
