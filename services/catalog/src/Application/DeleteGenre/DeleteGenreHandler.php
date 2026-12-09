<?php

declare(strict_types=1);

namespace App\Application\DeleteGenre;

use App\Domain\Film\FilmRepository;
use App\Domain\Genre\GenreInUse;
use App\Domain\Genre\GenreNotFound;
use App\Domain\Genre\GenreRepository;
use Symfony\Component\Uid\Uuid;

final readonly class DeleteGenreHandler
{
    public function __construct(
        private GenreRepository $genres,
        private FilmRepository $films,
    ) {
    }

    /**
     * Жанр удаляется, только если он не указан ни в одном фильме.
     *
     * @throws GenreNotFound
     * @throws GenreInUse
     */
    public function __invoke(DeleteGenre $command): void
    {
        $genre = Uuid::isValid($command->genreId) ? $this->genres->find(Uuid::fromString($command->genreId)) : null;
        if ($genre === null) {
            throw new GenreNotFound();
        }

        if ($this->films->isGenreUsed($genre)) {
            throw new GenreInUse();
        }

        $this->genres->remove($genre);
    }
}
