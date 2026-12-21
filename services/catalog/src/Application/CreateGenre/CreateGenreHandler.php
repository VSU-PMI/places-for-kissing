<?php

declare(strict_types=1);

namespace App\Application\CreateGenre;

use App\Domain\Genre\Genre;
use App\Domain\Genre\GenreAlreadyExists;
use App\Domain\Genre\GenreRepository;
use Symfony\Component\Uid\Uuid;

final readonly class CreateGenreHandler
{
    public function __construct(
        private GenreRepository $genres,
    ) {
    }

    /**
     * @throws GenreAlreadyExists
     */
    public function __invoke(CreateGenre $command): Genre
    {
        $existing = $this->genres->findByName($command->name);
        if ($existing !== null) {
            throw new GenreAlreadyExists($existing->name());
        }

        // UUID версии 7 начинается со времени создания: новые записи ложатся в конец индекса.
        $genre = new Genre(Uuid::v7(), $command->name);
        $this->genres->save($genre);

        return $genre;
    }
}
