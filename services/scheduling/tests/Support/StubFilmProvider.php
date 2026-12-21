<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Film\FilmProvider;

/**
 * Замена catalog в тестах (config/services.yaml, when@test): любой фильм в прокате и идёт 105 минут.
 */
final class StubFilmProvider implements FilmProvider
{
    public const string WITHDRAWN_FILM_ID = '01900000-0000-7000-8000-0000000000f0';

    public function getFilm(string $id): array
    {
        return ['id' => $id, 'durationMinutes' => 105, 'status' => $id === self::WITHDRAWN_FILM_ID ? 'withdrawn' : 'in_rotation'];
    }
}
