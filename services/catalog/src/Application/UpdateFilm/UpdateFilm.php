<?php

declare(strict_types=1);

namespace App\Application\UpdateFilm;

use App\Domain\Film\AgeRating;
use Symfony\Component\Uid\Uuid;

final readonly class UpdateFilm
{
    /**
     * @param list<Uuid> $genreIds    без повторов
     * @param list<Uuid> $directorIds без повторов, в нужном порядке
     * @param list<Uuid> $actorIds    без повторов, в порядке титров
     */
    public function __construct(
        public string $filmId,
        public string $title,
        public int $durationMinutes,
        public string $description,
        public AgeRating $ageRating,
        public array $genreIds,
        public array $directorIds,
        public array $actorIds,
    ) {
    }
}
