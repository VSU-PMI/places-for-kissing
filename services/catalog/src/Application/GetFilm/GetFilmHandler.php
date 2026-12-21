<?php

declare(strict_types=1);

namespace App\Application\GetFilm;

use App\Domain\Film\Film;
use App\Domain\Film\FilmNotFound;
use App\Domain\Film\FilmRepository;
use Symfony\Component\Uid\Uuid;

final readonly class GetFilmHandler
{
    public function __construct(
        private FilmRepository $films,
    ) {
    }

    /**
     * @throws FilmNotFound
     */
    public function __invoke(GetFilm $query): Film
    {
        // Строка из адреса, не похожая на UUID, означает то же, что неизвестный фильм.
        $film = Uuid::isValid($query->filmId) ? $this->films->find(Uuid::fromString($query->filmId)) : null;
        if ($film === null) {
            throw new FilmNotFound();
        }

        return $film;
    }
}
