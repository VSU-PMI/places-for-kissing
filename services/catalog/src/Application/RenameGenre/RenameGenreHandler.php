<?php

declare(strict_types=1);

namespace App\Application\RenameGenre;

use App\Domain\Genre\Genre;
use App\Domain\Genre\GenreAlreadyExists;
use App\Domain\Genre\GenreNotFound;
use App\Domain\Genre\GenreRepository;
use Symfony\Component\Uid\Uuid;

final readonly class RenameGenreHandler
{
    public function __construct(
        private GenreRepository $genres,
    ) {
    }

    /**
     * @throws GenreNotFound
     * @throws GenreAlreadyExists
     */
    public function __invoke(RenameGenre $command): Genre
    {
        // Строка из адреса, не похожая на UUID, означает то же, что неизвестный жанр.
        $genre = Uuid::isValid($command->genreId) ? $this->genres->find(Uuid::fromString($command->genreId)) : null;
        if ($genre === null) {
            throw new GenreNotFound();
        }

        // Переименовать жанр в его же название, например сменить регистр, можно.
        $existing = $this->genres->findByName($command->name);
        if ($existing !== null && !$existing->id()->equals($genre->id())) {
            throw new GenreAlreadyExists($existing->name());
        }

        $genre->rename($command->name);
        $this->genres->save($genre);

        return $genre;
    }
}
