<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\ChangeFilmStatus\ChangeFilmStatus;
use App\Application\ChangeFilmStatus\ChangeFilmStatusHandler;
use App\Application\CreateFilm\CreateFilm;
use App\Application\CreateFilm\CreateFilmHandler;
use App\Application\GetFilm\GetFilm;
use App\Application\GetFilm\GetFilmHandler;
use App\Application\ListFilms\ListFilms;
use App\Application\ListFilms\ListFilmsHandler;
use App\Application\UpdateFilm\UpdateFilm;
use App\Application\UpdateFilm\UpdateFilmHandler;
use App\Domain\Film\AgeRating;
use App\Domain\Film\Film;
use App\Domain\Film\FilmStatus;
use App\Domain\Genre\Genre;
use App\Domain\Person\Person;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Фильмы: операции listFilms, createFilm, getFilm, updateFilm, changeFilmStatus из contracts/catalog.yaml.
 * Удаления нет: фильм снимается с проката сменой статуса.
 */
#[Route('/api/v1/films', name: 'film_')]
final readonly class FilmController
{
    public function __construct(
        private JsonRequest $jsonRequest,
        private ValidatorInterface $validator,
        private CurrentUser $currentUser,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request, ListFilmsHandler $listFilms): Response
    {
        $films = $listFilms($this->readFilters($request));

        return new ApiJsonResponse(['items' => array_map(self::toArray(...), $films)]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request, CreateFilmHandler $createFilm): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $input = $this->readFilmInput($request);
        $film = $createFilm(new CreateFilm(
            $input['title'],
            $input['durationMinutes'],
            $input['description'],
            $input['ageRating'],
            $input['genreIds'],
            $input['directorIds'],
            $input['actorIds'],
        ));

        return new ApiJsonResponse(self::toArray($film), Response::HTTP_CREATED);
    }

    #[Route('/{filmId}', name: 'get', methods: ['GET'])]
    public function get(string $filmId, GetFilmHandler $getFilm): Response
    {
        return new ApiJsonResponse(self::toArray($getFilm(new GetFilm($filmId))));
    }

    #[Route('/{filmId}', name: 'update', methods: ['PUT'])]
    public function update(string $filmId, Request $request, UpdateFilmHandler $updateFilm): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $input = $this->readFilmInput($request);
        $film = $updateFilm(new UpdateFilm(
            $filmId,
            $input['title'],
            $input['durationMinutes'],
            $input['description'],
            $input['ageRating'],
            $input['genreIds'],
            $input['directorIds'],
            $input['actorIds'],
        ));

        return new ApiJsonResponse(self::toArray($film));
    }

    #[Route('/{filmId}/status', name: 'change_status', methods: ['PUT'])]
    public function changeStatus(string $filmId, Request $request, ChangeFilmStatusHandler $changeFilmStatus): Response
    {
        $this->currentUser->requireRole($request, 'admin');
        $body = $this->jsonRequest->decode($request, new Assert\Collection(fields: [
            'status' => new Assert\Sequentially([
                new Assert\NotNull(),
                new Assert\Choice(choices: array_column(FilmStatus::cases(), 'value')),
            ]),
        ]));

        $film = $changeFilmStatus(new ChangeFilmStatus($filmId, FilmStatus::from($body['status'])));

        return new ApiJsonResponse(self::toArray($film));
    }

    /**
     * Фильтры списка из строки запроса. Неизвестные параметры не мешают, неверное значение известного — 422.
     */
    private function readFilters(Request $request): ListFilms
    {
        $filters = $request->query->all();
        $id = new Assert\Sequentially([new Assert\Type('string'), new Assert\NotBlank(), new Assert\Uuid()]);

        $violations = $this->validator->validate($filters, new Assert\Collection(
            fields: [
                'status' => new Assert\Optional(new Assert\Sequentially([
                    new Assert\Type('string'),
                    new Assert\Choice(choices: array_column(FilmStatus::cases(), 'value')),
                ])),
                'genreId' => new Assert\Optional($id),
                'personId' => new Assert\Optional($id),
            ],
            allowExtraFields: true,
        ));
        if (count($violations) > 0) {
            throw ValidationFailed::fromViolations($violations);
        }

        return new ListFilms(
            isset($filters['status']) ? FilmStatus::from($filters['status']) : null,
            isset($filters['genreId']) ? Uuid::fromString($filters['genreId']) : null,
            isset($filters['personId']) ? Uuid::fromString($filters['personId']) : null,
        );
    }

    /**
     * Тело по схеме FilmInput: все поля обязательны, лишние запрещены.
     *
     * @return array{
     *     title: string,
     *     durationMinutes: int,
     *     description: string,
     *     ageRating: AgeRating,
     *     genreIds: list<Uuid>,
     *     directorIds: list<Uuid>,
     *     actorIds: list<Uuid>,
     * }
     */
    private function readFilmInput(Request $request): array
    {
        // Type и большинство других проверок пропускают null, поэтому NotNull стоит первым.
        $body = $this->jsonRequest->decode($request, new Assert\Collection(fields: [
            'title' => new Assert\Sequentially([
                new Assert\Type('string'),
                new Assert\NotBlank(normalizer: 'trim'),
                new Assert\Length(max: Film::TITLE_MAX_LENGTH, normalizer: 'trim'),
            ]),
            'durationMinutes' => new Assert\Sequentially([
                new Assert\NotNull(),
                new Assert\Type('integer'),
                new Assert\Range(min: Film::DURATION_MIN_MINUTES, max: Film::DURATION_MAX_MINUTES),
            ]),
            'description' => new Assert\Sequentially([
                new Assert\NotNull(),
                new Assert\Type('string'),
                new Assert\Length(max: Film::DESCRIPTION_MAX_LENGTH),
            ]),
            'ageRating' => new Assert\Sequentially([
                new Assert\NotNull(),
                new Assert\Choice(choices: array_column(AgeRating::cases(), 'value')),
            ]),
            'genreIds' => self::idList(Film::GENRES_MAX_COUNT),
            'directorIds' => self::idList(Film::DIRECTORS_MAX_COUNT),
            'actorIds' => self::idList(Film::ACTORS_MAX_COUNT),
        ]));

        return [
            'title' => trim($body['title']),
            'durationMinutes' => $body['durationMinutes'],
            'description' => $body['description'],
            'ageRating' => AgeRating::from($body['ageRating']),
            'genreIds' => self::toUuids($body['genreIds']),
            'directorIds' => self::toUuids($body['directorIds']),
            'actorIds' => self::toUuids($body['actorIds']),
        ];
    }

    /**
     * Список UUID без повторов, может быть пустым.
     */
    private static function idList(int $maxCount): Assert\Sequentially
    {
        return new Assert\Sequentially([
            new Assert\NotNull(),
            new Assert\Type('array'),
            new Assert\Count(max: $maxCount),
            new Assert\All(new Assert\Sequentially([
                new Assert\NotNull(),
                new Assert\Type('string'),
                new Assert\Uuid(),
            ])),
            // Один и тот же UUID можно записать большими и маленькими буквами.
            new Assert\Unique(normalizer: 'strtolower'),
        ]);
    }

    /**
     * @param list<string> $ids
     *
     * @return list<Uuid>
     */
    private static function toUuids(array $ids): array
    {
        return array_map(static fn (string $id): Uuid => Uuid::fromString($id), $ids);
    }

    /**
     * Фильм по схеме Film.
     *
     * @return array<string, mixed>
     */
    private static function toArray(Film $film): array
    {
        return [
            'id' => $film->id()->toRfc4122(),
            'title' => $film->title(),
            'durationMinutes' => $film->durationMinutes(),
            'description' => $film->description(),
            'ageRating' => $film->ageRating()->value,
            'genres' => array_map(self::reference(...), $film->genres()),
            'directors' => array_map(self::reference(...), $film->directors()),
            'actors' => array_map(self::reference(...), $film->actors()),
            'status' => $film->status()->value,
        ];
    }

    /**
     * Жанр или человек внутри фильма: схемы Genre и Person.
     *
     * @return array{id: string, name: string}
     */
    private static function reference(Genre|Person $item): array
    {
        return ['id' => $item->id()->toRfc4122(), 'name' => $item->name()];
    }
}
