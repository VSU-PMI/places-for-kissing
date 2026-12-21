<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Uid\Uuid;

/**
 * Каждый ответ здесь дополнительно сверяется с contracts/catalog.yaml (см. ApiTestCase::request).
 */
final class FilmControllerTest extends ApiTestCase
{
    private const string UNKNOWN_ID = '0193a5b2-7c41-7d2e-9f10-3b6c2a4e8d99';

    public function testListIsEmptyWhenThereAreNoFilms(): void
    {
        $response = $this->request('GET', '/api/v1/films');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['items' => []], $this->responseBody());
    }

    public function testCreatesFilmInRotation(): void
    {
        $thriller = $this->createGenre('Триллер');
        $action = $this->createGenre('боевик');
        $crime = $this->createGenre('Криминал');
        $tarantino = $this->createPerson('Квентин Тарантино');
        $thurman = $this->createPerson('Ума Турман');
        $liu = $this->createPerson('Люси Лью');

        $response = $this->request('POST', '/api/v1/films', self::filmInput([
            'genreIds' => [$thriller, $action, $crime],
            'directorIds' => [$tarantino],
            // Один человек может быть и режиссёром, и актёром.
            'actorIds' => [$thurman, $liu, $tarantino],
        ]));

        self::assertSame(201, $response->getStatusCode());
        $film = $this->responseBody();
        self::assertTrue(Uuid::isValid($film['id']));
        self::assertSame([
            'id' => $film['id'],
            'title' => 'Убить Билла',
            'durationMinutes' => 111,
            'description' => 'Бывшая наёмная убийца мстит соратникам.',
            'ageRating' => '18+',
            'genres' => [
                ['id' => $action, 'name' => 'боевик'],
                ['id' => $crime, 'name' => 'Криминал'],
                ['id' => $thriller, 'name' => 'Триллер'],
            ],
            'directors' => [['id' => $tarantino, 'name' => 'Квентин Тарантино']],
            'actors' => [
                ['id' => $thurman, 'name' => 'Ума Турман'],
                ['id' => $liu, 'name' => 'Люси Лью'],
                ['id' => $tarantino, 'name' => 'Квентин Тарантино'],
            ],
            'status' => 'in_rotation',
        ], $film);

        $this->request('GET', '/api/v1/films/' . $film['id']);
        self::assertSame($film, $this->responseBody());
    }

    public function testCreatesFilmWithoutGenresPeopleAndDescription(): void
    {
        $response = $this->request('POST', '/api/v1/films', self::filmInput(['description' => '']));

        self::assertSame(201, $response->getStatusCode());
        $film = $this->responseBody();
        self::assertSame('', $film['description']);
        self::assertSame([[], [], []], [$film['genres'], $film['directors'], $film['actors']]);
    }

    public function testTrimsSpacesAroundTitle(): void
    {
        $this->request('POST', '/api/v1/films', self::filmInput(['title' => '  Убить Билла  ']));

        self::assertSame('Убить Билла', $this->responseBody()['title']);
    }

    public function testAcceptsBoundaryValues(): void
    {
        $genres = array_map(fn (int $number): string => $this->createGenre('Жанр ' . $number), range(1, 10));
        $people = array_map(fn (int $number): string => $this->createPerson('Человек ' . $number), range(1, 50));

        $this->createFilm([
            'title' => str_repeat('я', 255),
            'durationMinutes' => 1,
            'description' => str_repeat('я', 10000),
            'ageRating' => '0+',
            'genreIds' => $genres,
            'directorIds' => array_slice($people, 0, 10),
            'actorIds' => $people,
        ]);
        $this->createFilm(['durationMinutes' => 600]);

        $this->request('GET', '/api/v1/films');
        self::assertCount(2, $this->responseBody()['items']);
    }

    /**
     * @param array<mixed>|string $body
     */
    #[DataProvider('invalidBodies')]
    public function testRejectsInvalidBody(array|string $body, string $message): void
    {
        $response = $this->request('POST', '/api/v1/films', $body);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['error' => 'VALIDATION_FAILED', 'message' => $message], $this->responseBody());
        $this->request('GET', '/api/v1/films');
        self::assertSame([], $this->responseBody()['items']);
    }

    /**
     * @return iterable<string, array{array<mixed>|string, string}>
     */
    public static function invalidBodies(): iterable
    {
        $id = Uuid::v7()->toRfc4122();

        yield 'no title' => [self::filmInputWithout('title'), 'title: This field is missing.'];
        yield 'blank title' => [self::filmInput(['title' => '   ']), 'title: This value should not be blank.'];
        yield 'title is null' => [self::filmInput(['title' => null]), 'title: This value should not be blank.'];
        yield 'title is not a string' => [self::filmInput(['title' => 5]), 'title: This value should be of type string.'];
        yield 'title longer than 255' => [
            self::filmInput(['title' => str_repeat('я', 256)]),
            'title: This value is too long. It should have 255 characters or less.',
        ];

        yield 'no duration' => [self::filmInputWithout('durationMinutes'), 'durationMinutes: This field is missing.'];
        yield 'duration is null' => [self::filmInput(['durationMinutes' => null]), 'durationMinutes: This value should not be null.'];
        yield 'duration is a string' => [
            self::filmInput(['durationMinutes' => '111']),
            'durationMinutes: This value should be of type integer.',
        ];
        yield 'duration is fractional' => [
            self::filmInput(['durationMinutes' => 111.5]),
            'durationMinutes: This value should be of type integer.',
        ];
        yield 'duration is 0' => [
            self::filmInput(['durationMinutes' => 0]),
            'durationMinutes: This value should be between 1 and 600.',
        ];
        yield 'duration is 601' => [
            self::filmInput(['durationMinutes' => 601]),
            'durationMinutes: This value should be between 1 and 600.',
        ];

        yield 'no description' => [self::filmInputWithout('description'), 'description: This field is missing.'];
        yield 'description is null' => [self::filmInput(['description' => null]), 'description: This value should not be null.'];
        yield 'description longer than 10000' => [
            self::filmInput(['description' => str_repeat('я', 10001)]),
            'description: This value is too long. It should have 10000 characters or less.',
        ];

        yield 'no age rating' => [self::filmInputWithout('ageRating'), 'ageRating: This field is missing.'];
        yield 'age rating is null' => [self::filmInput(['ageRating' => null]), 'ageRating: This value should not be null.'];
        yield 'unknown age rating' => [
            self::filmInput(['ageRating' => '21+']),
            'ageRating: The value you selected is not a valid choice.',
        ];
        yield 'age rating is a number' => [
            self::filmInput(['ageRating' => 18]),
            'ageRating: The value you selected is not a valid choice.',
        ];

        yield 'no genres' => [self::filmInputWithout('genreIds'), 'genreIds: This field is missing.'];
        yield 'genres is null' => [self::filmInput(['genreIds' => null]), 'genreIds: This value should not be null.'];
        yield 'genres is a string' => [self::filmInput(['genreIds' => $id]), 'genreIds: This value should be of type array.'];
        yield 'genres is an object' => [
            self::filmInput(['genreIds' => ['first' => $id]]),
            'genreIds: This value should be of type array.',
        ];
        yield '11 genres' => [
            self::filmInput(['genreIds' => self::newIds(11)]),
            'genreIds: This collection should contain 10 elements or less.',
        ];
        yield 'genre id is not a UUID' => [
            self::filmInput(['genreIds' => [$id, 'not-a-uuid']]),
            'genreIds.1: This is not a valid UUID.',
        ];
        yield 'genre id is a number' => [self::filmInput(['genreIds' => [5]]), 'genreIds.0: This value should be of type string.'];
        yield 'genre id is null' => [self::filmInput(['genreIds' => [null]]), 'genreIds.0: This value should not be null.'];
        yield 'repeated genre' => [
            self::filmInput(['genreIds' => [$id, $id]]),
            'genreIds: This collection should contain only unique elements.',
        ];
        yield 'repeated genre in other letter case' => [
            self::filmInput(['genreIds' => [$id, strtoupper($id)]]),
            'genreIds: This collection should contain only unique elements.',
        ];

        yield '11 directors' => [
            self::filmInput(['directorIds' => self::newIds(11)]),
            'directorIds: This collection should contain 10 elements or less.',
        ];
        yield 'repeated director' => [
            self::filmInput(['directorIds' => [$id, $id]]),
            'directorIds: This collection should contain only unique elements.',
        ];
        yield '51 actors' => [
            self::filmInput(['actorIds' => self::newIds(51)]),
            'actorIds: This collection should contain 50 elements or less.',
        ];
        yield 'actor id is not a UUID' => [
            self::filmInput(['actorIds' => ['not-a-uuid']]),
            'actorIds.0: This is not a valid UUID.',
        ];

        // Статус нового фильма всегда in_rotation, задать его при создании нельзя.
        yield 'status is not expected' => [self::filmInput(['status' => 'withdrawn']), 'status: This field was not expected.'];
        yield 'several errors at once' => [
            self::filmInput(['title' => '', 'durationMinutes' => 0]),
            'title: This value should not be blank. durationMinutes: This value should be between 1 and 600.',
        ];
    }

    public function testRejectsBodyThatIsNotJson(): void
    {
        $response = $this->request('POST', '/api/v1/films', '{"title": ');

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('MALFORMED_REQUEST', $this->responseBody()['error']);
    }

    #[DataProvider('fieldsWithUnknownReference')]
    public function testRejectsReferenceToMissingGenreOrPerson(string $field, string $message): void
    {
        $input = self::filmInput([
            'genreIds' => [$this->createGenre('Боевик')],
            'directorIds' => [$this->createPerson('Квентин Тарантино')],
            'actorIds' => [$this->createPerson('Ума Турман')],
        ]);
        $input[$field][] = self::UNKNOWN_ID;

        $response = $this->request('POST', '/api/v1/films', $input);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['error' => 'VALIDATION_FAILED', 'message' => $message], $this->responseBody());
        $this->request('GET', '/api/v1/films');
        self::assertSame([], $this->responseBody()['items']);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function fieldsWithUnknownReference(): iterable
    {
        yield 'genre' => ['genreIds', 'genreIds: Genre not found: ' . self::UNKNOWN_ID];
        yield 'director' => ['directorIds', 'directorIds: Person not found: ' . self::UNKNOWN_ID];
        yield 'actor' => ['actorIds', 'actorIds: Person not found: ' . self::UNKNOWN_ID];
    }

    public function testListsFilmsByTitleIgnoringCase(): void
    {
        $this->createFilm(['title' => 'Убить Билла']);
        $this->createFilm(['title' => 'амели']);
        $this->createFilm(['title' => 'Криминальное чтиво']);

        $this->request('GET', '/api/v1/films');

        self::assertSame(['амели', 'Криминальное чтиво', 'Убить Билла'], self::titles($this->responseBody()));
    }

    public function testFiltersListByStatusGenreAndPerson(): void
    {
        $action = $this->createGenre('Боевик');
        $drama = $this->createGenre('Драма');
        $tarantino = $this->createPerson('Квентин Тарантино');
        $thurman = $this->createPerson('Ума Турман');
        $tautou = $this->createPerson('Одри Тоту');
        $this->createFilm(['title' => 'Криминальное чтиво', 'genreIds' => [$drama, $action], 'directorIds' => [$tarantino], 'actorIds' => [$thurman]]);
        $killBill = $this->createFilm(['title' => 'Убить Билла', 'genreIds' => [$action], 'directorIds' => [$tarantino], 'actorIds' => [$thurman]]);
        $this->createFilm(['title' => 'Амели', 'genreIds' => [$drama], 'actorIds' => [$tautou]]);
        $this->request('PUT', '/api/v1/films/' . $killBill . '/status', ['status' => 'withdrawn']);

        $expectations = [
            '?status=in_rotation' => ['Амели', 'Криминальное чтиво'],
            '?status=withdrawn' => ['Убить Билла'],
            '?genreId=' . $action => ['Криминальное чтиво', 'Убить Билла'],
            // Режиссёр.
            '?personId=' . $tarantino => ['Криминальное чтиво', 'Убить Билла'],
            // Актриса.
            '?personId=' . $tautou => ['Амели'],
            '?status=in_rotation&genreId=' . $action . '&personId=' . $thurman => ['Криминальное чтиво'],
            '?genreId=' . self::UNKNOWN_ID => [],
            // Неизвестные параметры не мешают.
            '?sort=title' => ['Амели', 'Криминальное чтиво', 'Убить Билла'],
        ];
        foreach ($expectations as $query => $titles) {
            $response = $this->request('GET', '/api/v1/films' . $query);

            self::assertSame(200, $response->getStatusCode(), $query);
            self::assertSame($titles, self::titles($this->responseBody()), $query);
        }
    }

    public function testGenreFilterKeepsOtherGenresOfFilm(): void
    {
        $action = $this->createGenre('Боевик');
        $drama = $this->createGenre('Драма');
        $this->createFilm(['genreIds' => [$drama, $action]]);

        $this->request('GET', '/api/v1/films?genreId=' . $action);

        self::assertSame(['Боевик', 'Драма'], array_column($this->responseBody()['items'][0]['genres'], 'name'));
    }

    #[DataProvider('invalidFilters')]
    public function testRejectsInvalidFilter(string $query, string $message): void
    {
        $response = $this->request('GET', '/api/v1/films' . $query);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['error' => 'VALIDATION_FAILED', 'message' => $message], $this->responseBody());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidFilters(): iterable
    {
        yield 'unknown status' => ['?status=archived', 'status: The value you selected is not a valid choice.'];
        yield 'empty status' => ['?status=', 'status: The value you selected is not a valid choice.'];
        yield 'status given as a list' => ['?status[]=withdrawn', 'status: This value should be of type string.'];
        yield 'genre id is not a UUID' => ['?genreId=not-a-uuid', 'genreId: This is not a valid UUID.'];
        yield 'empty person id' => ['?personId=', 'personId: This value should not be blank.'];
    }

    public function testUpdatesEverythingExceptStatus(): void
    {
        $action = $this->createGenre('Боевик');
        $crime = $this->createGenre('Криминал');
        $tarantino = $this->createPerson('Квентин Тарантино');
        $thurman = $this->createPerson('Ума Турман');
        $liu = $this->createPerson('Люси Лью');
        $fox = $this->createPerson('Вивика А. Фокс');
        $id = $this->createFilm(['genreIds' => [$action], 'directorIds' => [$tarantino], 'actorIds' => [$thurman, $liu, $fox]]);
        $this->request('PUT', '/api/v1/films/' . $id . '/status', ['status' => 'withdrawn']);

        // Лью уходит, Фокс переезжает вперёд, Тарантино остаётся режиссёром и добавляется актёром.
        $response = $this->request('PUT', '/api/v1/films/' . $id, [
            'title' => 'Убить Билла. Фильм 1',
            'durationMinutes' => 112,
            'description' => 'Новое описание',
            'ageRating' => '16+',
            'genreIds' => [$crime, $action],
            'directorIds' => [$tarantino],
            'actorIds' => [$fox, $thurman, $tarantino],
        ]);

        self::assertSame(200, $response->getStatusCode());
        $film = $this->responseBody();
        self::assertSame([
            'id' => $id,
            'title' => 'Убить Билла. Фильм 1',
            'durationMinutes' => 112,
            'description' => 'Новое описание',
            'ageRating' => '16+',
            'genres' => [['id' => $action, 'name' => 'Боевик'], ['id' => $crime, 'name' => 'Криминал']],
            'directors' => [['id' => $tarantino, 'name' => 'Квентин Тарантино']],
            'actors' => [
                ['id' => $fox, 'name' => 'Вивика А. Фокс'],
                ['id' => $thurman, 'name' => 'Ума Турман'],
                ['id' => $tarantino, 'name' => 'Квентин Тарантино'],
            ],
            'status' => 'withdrawn',
        ], $film);

        $this->request('GET', '/api/v1/films/' . $id);
        self::assertSame($film, $this->responseBody());
    }

    public function testUpdateReturnsGenresByNameAfterReplacingOne(): void
    {
        $action = $this->createGenre('Боевик');
        $drama = $this->createGenre('Драма');
        $crime = $this->createGenre('Криминал');
        $id = $this->createFilm(['genreIds' => [$drama, $crime]]);

        // Добавленный Боевик по алфавиту стоит раньше оставшейся Драмы.
        $this->request('PUT', '/api/v1/films/' . $id, self::filmInput(['genreIds' => [$drama, $action]]));

        self::assertSame(['Боевик', 'Драма'], array_column($this->responseBody()['genres'], 'name'));
    }

    public function testUpdateCanClearGenresAndPeople(): void
    {
        $id = $this->createFilm([
            'genreIds' => [$this->createGenre('Боевик')],
            'directorIds' => [$this->createPerson('Квентин Тарантино')],
            'actorIds' => [$this->createPerson('Ума Турман')],
        ]);

        $this->request('PUT', '/api/v1/films/' . $id, self::filmInput());

        $this->request('GET', '/api/v1/films/' . $id);
        $film = $this->responseBody();
        self::assertSame([[], [], []], [$film['genres'], $film['directors'], $film['actors']]);
    }

    public function testRejectedUpdateLeavesFilmUnchanged(): void
    {
        $action = $this->createGenre('Боевик');
        $id = $this->createFilm(['genreIds' => [$action]]);
        $this->request('GET', '/api/v1/films/' . $id);
        $before = $this->responseBody();

        $response = $this->request('PUT', '/api/v1/films/' . $id, self::filmInput([
            'title' => 'Другое название',
            'genreIds' => [self::UNKNOWN_ID],
        ]));

        self::assertSame(422, $response->getStatusCode());
        self::assertSame('genreIds: Genre not found: ' . self::UNKNOWN_ID, $this->responseBody()['message']);
        $this->request('GET', '/api/v1/films/' . $id);
        self::assertSame($before, $this->responseBody());
    }

    public function testRejectsUpdateWithInvalidBody(): void
    {
        $id = $this->createFilm();

        $response = $this->request('PUT', '/api/v1/films/' . $id, self::filmInput(['durationMinutes' => 601]));

        self::assertSame(422, $response->getStatusCode());
    }

    public function testWithdrawsFilmAndReturnsItToRotation(): void
    {
        $id = $this->createFilm();

        $response = $this->request('PUT', '/api/v1/films/' . $id . '/status', ['status' => 'withdrawn']);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('withdrawn', $this->responseBody()['status']);
        self::assertSame('Убить Билла', $this->responseBody()['title']);

        // Тот же статус повторно — не ошибка.
        $response = $this->request('PUT', '/api/v1/films/' . $id . '/status', ['status' => 'withdrawn']);
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('withdrawn', $this->responseBody()['status']);

        $this->request('PUT', '/api/v1/films/' . $id . '/status', ['status' => 'in_rotation']);
        $this->request('GET', '/api/v1/films/' . $id);
        self::assertSame('in_rotation', $this->responseBody()['status']);
    }

    /**
     * @param array<mixed>|string $body
     */
    #[DataProvider('invalidStatusBodies')]
    public function testRejectsInvalidStatus(array|string $body, string $message): void
    {
        $id = $this->createFilm();

        $response = $this->request('PUT', '/api/v1/films/' . $id . '/status', $body);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['error' => 'VALIDATION_FAILED', 'message' => $message], $this->responseBody());
    }

    /**
     * @return iterable<string, array{array<mixed>|string, string}>
     */
    public static function invalidStatusBodies(): iterable
    {
        yield 'no status' => ['{}', 'status: This field is missing.'];
        yield 'status is null' => [['status' => null], 'status: This value should not be null.'];
        yield 'unknown status' => [['status' => 'archived'], 'status: The value you selected is not a valid choice.'];
        yield 'extra field' => [['status' => 'withdrawn', 'reason' => 'Конец проката'], 'reason: This field was not expected.'];
    }

    /**
     * @param array<mixed>|null $body
     */
    #[DataProvider('requestsToUnknownFilm')]
    public function testReportsUnknownFilm(string $method, string $uri, ?array $body): void
    {
        $this->createFilm();

        $response = $this->request($method, $uri, $body);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(['error' => 'FILM_NOT_FOUND', 'message' => 'Film not found'], $this->responseBody());
    }

    /**
     * @return iterable<string, array{string, string, array<mixed>|null}>
     */
    public static function requestsToUnknownFilm(): iterable
    {
        foreach ([self::UNKNOWN_ID => 'no such film', 'not-a-uuid' => 'id is not a UUID'] as $id => $case) {
            yield 'get, ' . $case => ['GET', '/api/v1/films/' . $id, null];
            yield 'update, ' . $case => ['PUT', '/api/v1/films/' . $id, self::filmInput()];
            yield 'change status, ' . $case => ['PUT', '/api/v1/films/' . $id . '/status', ['status' => 'withdrawn']];
        }
    }

    /**
     * Данные фильма без жанров и людей; $changes заменяют или добавляют поля.
     *
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    private static function filmInput(array $changes = []): array
    {
        return array_replace([
            'title' => 'Убить Билла',
            'durationMinutes' => 111,
            'description' => 'Бывшая наёмная убийца мстит соратникам.',
            'ageRating' => '18+',
            'genreIds' => [],
            'directorIds' => [],
            'actorIds' => [],
        ], $changes);
    }

    /**
     * @return array<string, mixed>
     */
    private static function filmInputWithout(string $field): array
    {
        $input = self::filmInput();
        unset($input[$field]);

        return $input;
    }

    /**
     * @return list<string>
     */
    private static function newIds(int $count): array
    {
        return array_map(static fn (): string => Uuid::v7()->toRfc4122(), range(1, $count));
    }

    /**
     * @param array<mixed> $list тело ответа со списком
     *
     * @return list<string>
     */
    private static function titles(array $list): array
    {
        return array_column($list['items'], 'title');
    }

    /**
     * @param array<string, mixed> $changes
     */
    private function createFilm(array $changes = []): string
    {
        $response = $this->request('POST', '/api/v1/films', self::filmInput($changes));
        self::assertSame(201, $response->getStatusCode(), (string) $response->getContent());

        return $this->responseBody()['id'];
    }

    private function createGenre(string $name): string
    {
        $response = $this->request('POST', '/api/v1/genres', ['name' => $name]);
        self::assertSame(201, $response->getStatusCode());

        return $this->responseBody()['id'];
    }

    private function createPerson(string $name): string
    {
        $response = $this->request('POST', '/api/v1/people', ['name' => $name]);
        self::assertSame(201, $response->getStatusCode());

        return $this->responseBody()['id'];
    }
}
