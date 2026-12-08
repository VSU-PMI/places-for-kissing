<?php

declare(strict_types=1);

namespace App\Application\UpdateFilm;

use App\Application\FilmReferences\FilmReferences;
use App\Application\FilmReferences\UnknownFilmReference;
use App\Domain\Film\Film;
use App\Domain\Film\FilmNotFound;
use App\Domain\Film\FilmRepository;
use Symfony\Component\Uid\Uuid;

/**
 * Заменяет все данные фильма, кроме статуса.
 */
final readonly class UpdateFilmHandler
{
    public function __construct(
        private FilmRepository $films,
        private FilmReferences $references,
    ) {
    }

    /**
     * @throws FilmNotFound
     * @throws UnknownFilmReference
     */
    public function __invoke(UpdateFilm $command): Film
    {
        $film = Uuid::isValid($command->filmId) ? $this->films->find(Uuid::fromString($command->filmId)) : null;
        if ($film === null) {
            throw new FilmNotFound();
        }

        $film->update(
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
