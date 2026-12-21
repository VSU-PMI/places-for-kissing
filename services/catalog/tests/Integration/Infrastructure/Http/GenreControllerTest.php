<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Каждый ответ здесь дополнительно сверяется с contracts/catalog.yaml (см. ApiTestCase::request).
 */
final class GenreControllerTest extends ApiTestCase
{
    private const string UNKNOWN_ID = '0193a5b0-1a2b-7c3d-8e4f-5a6b7c8d9e99';

    public function testListIsEmptyWhenThereAreNoGenres(): void
    {
        $response = $this->request('GET', '/api/v1/genres');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['items' => []], $this->responseBody());
    }

    public function testListsGenresByNameIgnoringCase(): void
    {
        $this->createGenre('Триллер');
        $this->createGenre('аниме');
        $this->createGenre('Боевик');

        $this->request('GET', '/api/v1/genres');

        self::assertSame(['аниме', 'Боевик', 'Триллер'], array_column($this->responseBody()['items'], 'name'));
    }

    public function testCreatesGenre(): void
    {
        $response = $this->request('POST', '/api/v1/genres', ['name' => 'Боевик']);

        self::assertSame(201, $response->getStatusCode());
        $genre = $this->responseBody();
        self::assertSame('Боевик', $genre['name']);

        $this->request('GET', '/api/v1/genres');
        self::assertSame([$genre], $this->responseBody()['items']);
    }

    public function testTrimsSpacesAroundName(): void
    {
        $this->request('POST', '/api/v1/genres', ['name' => '  Боевик  ']);

        self::assertSame('Боевик', $this->responseBody()['name']);
    }

    public function testRejectsNameThatAlreadyExistsInAnotherCase(): void
    {
        $this->createGenre('Боевик');

        $response = $this->request('POST', '/api/v1/genres', ['name' => 'боевик']);

        self::assertSame(409, $response->getStatusCode());
        self::assertSame(
            ['error' => 'GENRE_ALREADY_EXISTS', 'message' => 'Genre already exists: Боевик'],
            $this->responseBody(),
        );
    }

    /**
     * @param array<mixed>|string $body
     */
    #[DataProvider('invalidBodies')]
    public function testRejectsInvalidBody(array|string $body, string $message): void
    {
        $response = $this->request('POST', '/api/v1/genres', $body);

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(['error' => 'VALIDATION_FAILED', 'message' => $message], $this->responseBody());
    }

    /**
     * @return iterable<string, array{array<mixed>|string, string}>
     */
    public static function invalidBodies(): iterable
    {
        // Строкой: пустой массив PHP кодируется в JSON-массив [], а нужен пустой объект.
        yield 'no name' => ['{}', 'name: This field is missing.'];
        yield 'blank name' => [['name' => '   '], 'name: This value should not be blank.'];
        yield 'name longer than 100' => [
            ['name' => str_repeat('я', 101)],
            'name: This value is too long. It should have 100 characters or less.',
        ];
        yield 'name is not a string' => [['name' => 5], 'name: This value should be of type string.'];
        yield 'extra field' => [['name' => 'Боевик', 'color' => 'red'], 'color: This field was not expected.'];
    }

    public function testAcceptsNameOfExactly100Characters(): void
    {
        $response = $this->request('POST', '/api/v1/genres', ['name' => str_repeat('я', 100)]);

        self::assertSame(201, $response->getStatusCode());
    }

    public function testRejectsBodyThatIsNotJson(): void
    {
        $response = $this->request('POST', '/api/v1/genres', '{"name": ');

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('MALFORMED_REQUEST', $this->responseBody()['error']);
    }

    public function testRenamesGenre(): void
    {
        $id = $this->createGenre('Боевик');

        $response = $this->request('PUT', '/api/v1/genres/' . $id, ['name' => 'Криминал']);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['id' => $id, 'name' => 'Криминал'], $this->responseBody());
    }

    public function testRenamesGenreToItsOwnNameInAnotherCase(): void
    {
        $id = $this->createGenre('боевик');

        $response = $this->request('PUT', '/api/v1/genres/' . $id, ['name' => 'Боевик']);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Боевик', $this->responseBody()['name']);
    }

    public function testRejectsRenameToNameOfAnotherGenre(): void
    {
        $this->createGenre('Боевик');
        $id = $this->createGenre('Криминал');

        $response = $this->request('PUT', '/api/v1/genres/' . $id, ['name' => 'БОЕВИК']);

        self::assertSame(409, $response->getStatusCode());
        self::assertSame('GENRE_ALREADY_EXISTS', $this->responseBody()['error']);
    }

    public function testRejectsRenameWithInvalidBody(): void
    {
        $id = $this->createGenre('Боевик');

        $response = $this->request('PUT', '/api/v1/genres/' . $id, ['name' => '']);

        self::assertSame(422, $response->getStatusCode());
    }

    public function testDeletesGenre(): void
    {
        $id = $this->createGenre('Боевик');

        $response = $this->request('DELETE', '/api/v1/genres/' . $id);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('', $response->getContent());
        $this->request('GET', '/api/v1/genres');
        self::assertSame([], $this->responseBody()['items']);
    }

    /**
     * @param array<mixed>|null $body
     */
    #[DataProvider('requestsToUnknownGenre')]
    public function testReportsUnknownGenre(string $method, string $id, ?array $body): void
    {
        $this->createGenre('Боевик');

        $response = $this->request($method, '/api/v1/genres/' . $id, $body);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(['error' => 'GENRE_NOT_FOUND', 'message' => 'Genre not found'], $this->responseBody());
    }

    /**
     * @return iterable<string, array{string, string, array<mixed>|null}>
     */
    public static function requestsToUnknownGenre(): iterable
    {
        yield 'rename, no such genre' => ['PUT', self::UNKNOWN_ID, ['name' => 'Криминал']];
        yield 'rename, id is not a UUID' => ['PUT', 'not-a-uuid', ['name' => 'Криминал']];
        yield 'delete, no such genre' => ['DELETE', self::UNKNOWN_ID, null];
        yield 'delete, id is not a UUID' => ['DELETE', 'not-a-uuid', null];
    }

    public function testDeletingTheSameGenreTwiceReportsUnknownGenre(): void
    {
        $id = $this->createGenre('Боевик');
        $this->request('DELETE', '/api/v1/genres/' . $id);

        $response = $this->request('DELETE', '/api/v1/genres/' . $id);

        self::assertSame(404, $response->getStatusCode());
    }

    public function testRejectsDeletingGenreUsedInFilm(): void
    {
        $id = $this->createGenre('Боевик');
        $this->createFilm([$id]);

        $response = $this->request('DELETE', '/api/v1/genres/' . $id);

        self::assertSame(409, $response->getStatusCode());
        self::assertSame(
            ['error' => 'GENRE_IN_USE', 'message' => 'Genre is used in films and cannot be deleted'],
            $this->responseBody(),
        );
        $this->request('GET', '/api/v1/genres');
        self::assertSame([$id], array_column($this->responseBody()['items'], 'id'));
    }

    public function testGenreOfWithdrawnFilmIsStillInUse(): void
    {
        $id = $this->createGenre('Боевик');
        $filmId = $this->createFilm([$id]);
        $this->request('PUT', '/api/v1/films/' . $filmId . '/status', ['status' => 'withdrawn']);

        $response = $this->request('DELETE', '/api/v1/genres/' . $id);

        self::assertSame(409, $response->getStatusCode());
    }

    public function testDeletesGenreOnceNoFilmUsesIt(): void
    {
        $id = $this->createGenre('Боевик');
        $filmId = $this->createFilm([$id]);
        $this->request('PUT', '/api/v1/films/' . $filmId, self::filmInput([]));

        $response = $this->request('DELETE', '/api/v1/genres/' . $id);

        self::assertSame(204, $response->getStatusCode());
    }

    private function createGenre(string $name): string
    {
        $response = $this->request('POST', '/api/v1/genres', ['name' => $name]);
        self::assertSame(201, $response->getStatusCode());

        return $this->responseBody()['id'];
    }

    /**
     * @param list<string> $genreIds
     */
    private function createFilm(array $genreIds): string
    {
        $response = $this->request('POST', '/api/v1/films', self::filmInput($genreIds));
        self::assertSame(201, $response->getStatusCode());

        return $this->responseBody()['id'];
    }

    /**
     * Данные фильма с этими жанрами, без людей.
     *
     * @param list<string> $genreIds
     *
     * @return array<string, mixed>
     */
    private static function filmInput(array $genreIds): array
    {
        return [
            'title' => 'Убить Билла',
            'durationMinutes' => 111,
            'description' => '',
            'ageRating' => '18+',
            'genreIds' => $genreIds,
            'directorIds' => [],
            'actorIds' => [],
        ];
    }
}
