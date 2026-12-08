<?php

declare(strict_types=1);

namespace App\Application\CreateFilm;

use App\Application\FilmReferences\FilmReferences;
use App\Application\FilmReferences\UnknownFilmReference;
use App\Domain\Film\Film;
use App\Domain\Film\FilmRepository;
use Symfony\Component\Uid\Uuid;

final readonly class CreateFilmHandler
{
    public function __construct(
        private FilmRepository $films,
        private FilmReferences $references,
    ) {
    }

    /**
     * @throws UnknownFilmReference
     */
    public function __invoke(CreateFilm $command): Film
    {
        $film = new Film(
            Uuid::v7(),
            $command->title,
            $command->durationMinutes,
            $command->description,
            $command->ageRating,
            $this->references->genres($command->genreIds),
            $this->references->people('directorIds', $command->directorIds),
            $this->references->people('actorIds', $command->actorIds),
        );
        $this->films->save($film);

        return $film;
    }
}
