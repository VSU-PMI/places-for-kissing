git diff -- deploy/local/docker-compose.yml<?php

declare(strict_types=1);

namespace App\Domain\Film;

interface FilmProvider
{
    /**
     * @return array{id: string, title?: string, durationMinutes: int, status: string}
     */
    public function getFilm(string $id): array;
}