<?php

declare(strict_types=1);

namespace App\Application\DeleteGenre;

use App\Domain\Genre\GenreNotFound;
use App\Domain\Genre\GenreRepository;
use Symfony\Component\Uid\Uuid;

final readonly class DeleteGenreHandler
{
    public function __construct(
        private GenreRepository $genres,
    ) {
    }

    /**
     * Проверка «жанр указан в фильмах» (GENRE_IN_USE) появится вместе с фильмами.
     *
     * @throws GenreNotFound
     */
    public function __invoke(DeleteGenre $command): void
    {
        $genre = Uuid::isValid($command->genreId) ? $this->genres->find(Uuid::fromString($command->genreId)) : null;
        if ($genre === null) {
            throw new GenreNotFound();
        }

        $this->genres->remove($genre);
    }
}
