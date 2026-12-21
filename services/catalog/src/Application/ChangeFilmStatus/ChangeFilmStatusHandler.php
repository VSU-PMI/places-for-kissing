<?php

declare(strict_types=1);

namespace App\Application\ChangeFilmStatus;

use App\Domain\Film\Film;
use App\Domain\Film\FilmNotFound;
use App\Domain\Film\FilmRepository;
use Symfony\Component\Uid\Uuid;

/**
 * Снимает фильм с проката или возвращает в прокат. Тот же статус повторно — не ошибка.
 */
final readonly class ChangeFilmStatusHandler
{
    public function __construct(
        private FilmRepository $films,
    ) {
    }

    /**
     * @throws FilmNotFound
     */
    public function __invoke(ChangeFilmStatus $command): Film
    {
        $film = Uuid::isValid($command->filmId) ? $this->films->find(Uuid::fromString($command->filmId)) : null;
        if ($film === null) {
            throw new FilmNotFound();
        }

        $film->changeStatus($command->status);
        $this->films->save($film);

        return $film;
    }
}
