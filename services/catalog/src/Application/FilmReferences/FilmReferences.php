<?php

declare(strict_types=1);

namespace App\Application\FilmReferences;

use App\Domain\Genre\Genre;
use App\Domain\Genre\GenreRepository;
use App\Domain\Person\Person;
use App\Domain\Person\PersonRepository;
use Symfony\Component\Uid\Uuid;

/**
 * Превращает id жанров и людей из данных фильма в объекты справочников.
 * Общее для создания и изменения фильма.
 */
final readonly class FilmReferences
{
    public function __construct(
        private GenreRepository $genres,
        private PersonRepository $people,
    ) {
    }

    /**
     * @param list<Uuid> $ids без повторов
     *
     * @return list<Genre> по названию
     *
     * @throws UnknownFilmReference если какого-то жанра нет
     */
    public function genres(array $ids): array
    {
        $genres = $this->genres->findMany($ids);
        $found = self::byId($genres);
        foreach ($ids as $id) {
            if (!isset($found[$id->toRfc4122()])) {
                throw UnknownFilmReference::genre($id);
            }
        }

        return $genres;
    }

    /**
     * @param string     $field directorIds или actorIds: попадёт в текст ошибки
     * @param list<Uuid> $ids   без повторов
     *
     * @return list<Person> в порядке $ids
     *
     * @throws UnknownFilmReference если кого-то нет
     */
    public function people(string $field, array $ids): array
    {
        $found = self::byId($this->people->findMany($ids));

        return array_map(
            static fn (Uuid $id): Person => $found[$id->toRfc4122()] ?? throw UnknownFilmReference::person($field, $id),
            $ids,
        );
    }

    /**
     * @template T of Genre|Person
     *
     * @param list<T> $items
     *
     * @return array<string, T>
     */
    private static function byId(array $items): array
    {
        $byId = [];
        foreach ($items as $item) {
            $byId[$item->id()->toRfc4122()] = $item;
        }

        return $byId;
    }
}
