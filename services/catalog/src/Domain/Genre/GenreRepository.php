<?php

declare(strict_types=1);

namespace App\Domain\Genre;

use Symfony\Component\Uid\Uuid;

interface GenreRepository
{
    public function find(Uuid $id): ?Genre;

    /**
     * Поиск без учёта регистра: «боевик» находит «Боевик».
     */
    public function findByName(string $name): ?Genre;

    /**
     * @return list<Genre> жанры по названию
     */
    public function all(): array;

    /**
     * @throws GenreAlreadyExists если жанр с таким названием уже есть
     */
    public function save(Genre $genre): void;

    public function remove(Genre $genre): void;
}
