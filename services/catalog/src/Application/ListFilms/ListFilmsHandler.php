<?php

declare(strict_types=1);

namespace App\Application\ListFilms;

use App\Domain\Film\Film;
use App\Domain\Film\FilmRepository;

final readonly class ListFilmsHandler
{
    public function __construct(
        private FilmRepository $films,
    ) {
    }

    /**
     * @return list<Film> по названию; неизвестный жанр или человек в фильтре дают пустой список
     */
    public function __invoke(ListFilms $query): array
    {
        return $this->films->search($query->status, $query->genreId, $query->personId);
    }
}
