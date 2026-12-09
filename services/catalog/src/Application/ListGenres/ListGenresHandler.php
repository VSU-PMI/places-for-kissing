<?php

declare(strict_types=1);

namespace App\Application\ListGenres;

use App\Domain\Genre\Genre;
use App\Domain\Genre\GenreRepository;

/**
 * Команды у списка нет: параметров нет. У списка фильмов появятся фильтры, там будет и команда.
 */
final readonly class ListGenresHandler
{
    public function __construct(
        private GenreRepository $genres,
    ) {
    }

    /**
     * @return list<Genre> жанры по названию
     */
    public function __invoke(): array
    {
        return $this->genres->all();
    }
}
