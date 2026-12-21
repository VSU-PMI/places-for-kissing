<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Каждый ответ здесь дополнительно сверяется с contracts/catalog.yaml (см. ApiTestCase::request).
 */
final class PersonControllerTest extends ApiTestCase
{
    private const string UNKNOWN_ID = '0193a5b1-2b3c-7d4e-9f50-6a7b8c9d0e99';

    public function testListIsEmptyWhenThereAreNoPeople(): void
    {
        $response = $this->request('GET', '/api/v1/people');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['items' => []], $this->responseBody());
    }

    public function testListsPeopleByNameIgnoringCase(): void
    {
        $this->createPerson('Ума Турман');
        $this->createPerson('вивика А. Фокс');
        $this->createPerson('Квентин Тарантино');

        $this->request('GET', '/api/v1/people');

        self::assertSame(
            ['вивика А. Фокс', 'Квентин Тарантино', 'Ума Турман'],
            array_column($this->responseBody()['items'], 'name'),
        );
    }

    public function testCreatesPeopleWithTheSameName(): void
    {
        $firstId = $this->createPerson('Иван Петров');
        $secondId = $this->createPerson('Иван Петров');

        $this->request('GET', '/api/v1/people');

        self::assertNotSame($firstId, $secondId);
        self::assertSame([$firstId, $secondId], array_column($this->responseBody()['items'], 'id'));
    }

    public function testCreatesPerson(): void
    {
        $response = $this->request('POST', '/api/v1/people', ['name' => 'Квентин Тарантино']);

        self::assertSame(201, $response->getStatusCode());
        $person = $this->responseBody();
        self::assertSame('Квентин Тарантино', $person['name']);

        $this->request('GET', '/api/v1/people');
        self::assertSame([$person], $this->responseBody()['items']);
    }

    public function testTrimsSpacesAroundName(): void
    {
        $this->request('POST', '/api/v1/people', ['name' => '  Квентин Тарантино  ']);

        self::assertSame('Квентин Тарантино', $this->responseBody()['name']);
    }

    /**
     * @param array<mixed>|string $body
     */
    #[DataProvider('invalidBodies')]
    public function testRejectsInvalidBody(array|string $body, string $message): void
    {
        $response = $this->request('POST', '/api/v1/people', $body);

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
        yield 'name longer than 255' => [
            ['name' => str_repeat('я', 256)],
            'name: This value is too long. It should have 255 characters or less.',
        ];
        yield 'name is not a string' => [['name' => 5], 'name: This value should be of type string.'];
        yield 'extra field' => [
            ['name' => 'Квентин Тарантино', 'role' => 'director'],
            'role: This field was not expected.',
        ];
    }

    public function testAcceptsNameOfExactly255Characters(): void
    {
        $response = $this->request('POST', '/api/v1/people', ['name' => str_repeat('я', 255)]);

        self::assertSame(201, $response->getStatusCode());
    }

    public function testRejectsBodyThatIsNotJson(): void
    {
        $response = $this->request('POST', '/api/v1/people', '{"name": ');

        self::assertSame(400, $response->getStatusCode());
        self::assertSame('MALFORMED_REQUEST', $this->responseBody()['error']);
    }

    public function testGetsPerson(): void
    {
        $id = $this->createPerson('Квентин Тарантино');

        $response = $this->request('GET', '/api/v1/people/' . $id);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['id' => $id, 'name' => 'Квентин Тарантино'], $this->responseBody());
    }

    public function testUpdatesName(): void
    {
        $id = $this->createPerson('Вивика Фокс');

        $response = $this->request('PUT', '/api/v1/people/' . $id, ['name' => 'Вивика А. Фокс']);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['id' => $id, 'name' => 'Вивика А. Фокс'], $this->responseBody());
        $this->request('GET', '/api/v1/people/' . $id);
        self::assertSame('Вивика А. Фокс', $this->responseBody()['name']);
    }

    public function testRejectsUpdateWithInvalidBody(): void
    {
        $id = $this->createPerson('Квентин Тарантино');

        $response = $this->request('PUT', '/api/v1/people/' . $id, ['name' => '']);

        self::assertSame(422, $response->getStatusCode());
    }

    public function testDeletesPerson(): void
    {
        $id = $this->createPerson('Квентин Тарантино');

        $response = $this->request('DELETE', '/api/v1/people/' . $id);

        self::assertSame(204, $response->getStatusCode());
        self::assertSame('', $response->getContent());
        $this->request('GET', '/api/v1/people');
        self::assertSame([], $this->responseBody()['items']);
    }

    /**
     * @param array<mixed>|null $body
     */
    #[DataProvider('requestsToUnknownPerson')]
    public function testReportsUnknownPerson(string $method, string $id, ?array $body): void
    {
        $this->createPerson('Квентин Тарантино');

        $response = $this->request($method, '/api/v1/people/' . $id, $body);

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(['error' => 'PERSON_NOT_FOUND', 'message' => 'Person not found'], $this->responseBody());
    }

    /**
     * @return iterable<string, array{string, string, array<mixed>|null}>
     */
    public static function requestsToUnknownPerson(): iterable
    {
        yield 'get, no such person' => ['GET', self::UNKNOWN_ID, null];
        yield 'get, id is not a UUID' => ['GET', 'not-a-uuid', null];
        yield 'update, no such person' => ['PUT', self::UNKNOWN_ID, ['name' => 'Ума Турман']];
        yield 'update, id is not a UUID' => ['PUT', 'not-a-uuid', ['name' => 'Ума Турман']];
        yield 'delete, no such person' => ['DELETE', self::UNKNOWN_ID, null];
        yield 'delete, id is not a UUID' => ['DELETE', 'not-a-uuid', null];
    }

    public function testDeletingTheSamePersonTwiceReportsUnknownPerson(): void
    {
        $id = $this->createPerson('Квентин Тарантино');
        $this->request('DELETE', '/api/v1/people/' . $id);

        $response = $this->request('DELETE', '/api/v1/people/' . $id);

        self::assertSame(404, $response->getStatusCode());
    }

    #[DataProvider('roles')]
    public function testRejectsDeletingPersonUsedInFilm(string $field): void
    {
        $id = $this->createPerson('Квентин Тарантино');
        $this->createFilm([$field => [$id]]);

        $response = $this->request('DELETE', '/api/v1/people/' . $id);

        self::assertSame(409, $response->getStatusCode());
        self::assertSame(
            ['error' => 'PERSON_IN_USE', 'message' => 'Person is used in films and cannot be deleted'],
            $this->responseBody(),
        );
        $this->request('GET', '/api/v1/people');
        self::assertSame([$id], array_column($this->responseBody()['items'], 'id'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function roles(): iterable
    {
        yield 'director' => ['directorIds'];
        yield 'actor' => ['actorIds'];
    }

    public function testPersonOfWithdrawnFilmIsStillInUse(): void
    {
        $id = $this->createPerson('Квентин Тарантино');
        $filmId = $this->createFilm(['actorIds' => [$id]]);
        $this->request('PUT', '/api/v1/films/' . $filmId . '/status', ['status' => 'withdrawn']);

        $response = $this->request('DELETE', '/api/v1/people/' . $id);

        self::assertSame(409, $response->getStatusCode());
    }

    public function testDeletesPersonOnceNoFilmUsesThem(): void
    {
        $id = $this->createPerson('Квентин Тарантино');
        $filmId = $this->createFilm(['directorIds' => [$id], 'actorIds' => [$id]]);
        $this->request('PUT', '/api/v1/films/' . $filmId, self::filmInput([]));

        $response = $this->request('DELETE', '/api/v1/people/' . $id);

        self::assertSame(204, $response->getStatusCode());
    }

    private function createPerson(string $name): string
    {
        $response = $this->request('POST', '/api/v1/people', ['name' => $name]);
        self::assertSame(201, $response->getStatusCode());

        return $this->responseBody()['id'];
    }

    /**
     * @param array{directorIds?: list<string>, actorIds?: list<string>} $people
     */
    private function createFilm(array $people): string
    {
        $response = $this->request('POST', '/api/v1/films', self::filmInput($people));
        self::assertSame(201, $response->getStatusCode());

        return $this->responseBody()['id'];
    }

    /**
     * Данные фильма без жанров; режиссёры и актёры — из $people.
     *
     * @param array{directorIds?: list<string>, actorIds?: list<string>} $people
     *
     * @return array<string, mixed>
     */
    private static function filmInput(array $people): array
    {
        return array_replace([
            'title' => 'Убить Билла',
            'durationMinutes' => 111,
            'description' => '',
            'ageRating' => '18+',
            'genreIds' => [],
            'directorIds' => [],
            'actorIds' => [],
        ], $people);
    }
}
