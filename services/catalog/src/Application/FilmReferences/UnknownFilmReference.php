<?php

declare(strict_types=1);

namespace App\Application\FilmReferences;

use Symfony\Component\Uid\Uuid;

/**
 * В данных фильма указан жанр или человек, которого нет в справочнике.
 * По контракту это ошибка данных запроса (VALIDATION_FAILED), а не «не найдено».
 */
final class UnknownFilmReference extends \DomainException
{
    public static function genre(Uuid $id): self
    {
        return new self('genreIds: Genre not found: ' . $id->toRfc4122());
    }

    /**
     * @param string $field directorIds или actorIds
     */
    public static function person(string $field, Uuid $id): self
    {
        return new self($field . ': Person not found: ' . $id->toRfc4122());
    }
}
