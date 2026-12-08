<?php

declare(strict_types=1);

namespace App\Domain\Film;

use Symfony\Component\Uid\Uuid;

interface FilmRepository
{
    public function find(Uuid $id): ?Film;

    /**
     * Фильмы по названию. Фильтры сочетаются: фильм должен подходить под все заданные.
     *
     * @param Uuid|null $genreId  только фильмы с этим жанром
     * @param Uuid|null $personId только фильмы, где этот человек режиссёр или актёр
     *
     * @return list<Film>
     */
    public function search(?FilmStatus $status, ?Uuid $genreId, ?Uuid $personId): array;

    public function save(Film $film): void;
}
