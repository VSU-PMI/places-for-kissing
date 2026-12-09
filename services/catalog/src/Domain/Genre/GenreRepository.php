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
     * Жанры с этими id; тех, которых нет, в ответе просто не будет.
     *
     * @param list<Uuid> $ids
     *
     * @return list<Genre> по названию
     */
    public function findMany(array $ids): array;

    /**
     * @return list<Genre> жанры по названию
     */
    public function all(): array;

    /**
     * @throws GenreAlreadyExists если жанр с таким названием уже есть
     */
    public function save(Genre $genre): void;

    /**
     * @throws GenreInUse если жанр указан в фильме
     */
    public function remove(Genre $genre): void;
}
