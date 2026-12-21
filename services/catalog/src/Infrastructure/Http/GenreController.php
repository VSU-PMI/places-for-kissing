<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\CreateGenre\CreateGenre;
use App\Application\CreateGenre\CreateGenreHandler;
use App\Application\DeleteGenre\DeleteGenre;
use App\Application\DeleteGenre\DeleteGenreHandler;
use App\Application\ListGenres\ListGenresHandler;
use App\Application\RenameGenre\RenameGenre;
use App\Application\RenameGenre\RenameGenreHandler;
use App\Domain\Genre\Genre;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Справочник жанров: операции listGenres, createGenre, renameGenre, deleteGenre из contracts/catalog.yaml.
 */
#[Route('/api/v1/genres', name: 'genre_')]
final readonly class GenreController
{
    public function __construct(
        private JsonRequest $jsonRequest,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(ListGenresHandler $listGenres): Response
    {
        return new ApiJsonResponse(['items' => array_map(self::toArray(...), $listGenres())]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, CreateGenreHandler $createGenre): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $name = $this->readName($request);

        return new ApiJsonResponse(self::toArray($createGenre(new CreateGenre($name))), Response::HTTP_CREATED);
    }

    #[Route('/{genreId}', name: 'rename', methods: ['PUT'])]
    public function rename(string $genreId, Request $request, RenameGenreHandler $renameGenre): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $name = $this->readName($request);

        return new ApiJsonResponse(self::toArray($renameGenre(new RenameGenre($genreId, $name))));
    }

    #[Route('/{genreId}', name: 'delete', methods: ['DELETE'])]
    public function delete(string $genreId, Request $request, DeleteGenreHandler $deleteGenre): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $deleteGenre(new DeleteGenre($genreId));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Тело по схеме GenreInput: только поле name, строка от 1 до 100 символов без учёта пробелов по краям.
     */
    private function readName(Request $request): string
    {
        $body = $this->jsonRequest->decode($request, new Assert\Collection(fields: [
            'name' => new Assert\Sequentially([
                new Assert\Type('string'),
                new Assert\NotBlank(normalizer: 'trim'),
                new Assert\Length(max: Genre::NAME_MAX_LENGTH, normalizer: 'trim'),
            ]),
        ]));

        return trim($body['name']);
    }

    /**
     * Жанр по схеме Genre.
     *
     * @return array{id: string, name: string}
     */
    private static function toArray(Genre $genre): array
    {
        return ['id' => $genre->id()->toRfc4122(), 'name' => $genre->name()];
    }
}
