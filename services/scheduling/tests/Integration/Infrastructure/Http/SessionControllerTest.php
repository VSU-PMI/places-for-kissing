<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use App\Tests\Support\StubFilmProvider;
use App\Tests\Support\StubSessionBookings;
use Doctrine\DBAL\Connection;
use Firebase\JWT\JWT;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Создание, изменение и отмена сеансов. Сеанс в тестах занимает зал на 2 часа: фильм 105 минут и уборка 15.
 */
final class SessionControllerTest extends WebTestCase
{
    private const string ADMIN = '01900000-0000-7000-8000-0000000000dd';
    private const string EDITOR = '01900000-0000-7000-8000-0000000000ee';
    private const string FILM = '01900000-0000-7000-8000-0000000000f1';
    private const string UNKNOWN_ID = '01900000-0000-7000-8000-0000000000ff';

    private KernelBrowser $client;
    private string $hall;

    protected function setUp(): void
    {
        StubSessionBookings::$exist = false;
        $this->client = self::createClient();
        $this->hall = $this->send('POST', '/api/v1/halls', ['name' => 'Зал', 'rows' => [5]])['id'];
    }

    public function testStartTimeKeepsItsOffset(): void
    {
        $created = $this->send('POST', '/api/v1/sessions', $this->input('2030-01-01T18:00:00+03:00'));
        self::assertSame('2030-01-01T15:00:00Z', $created['startsAt']);
        self::assertSame('2030-01-01T15:00:00Z', $this->send('GET', '/api/v1/sessions/' . $created['id'])['startsAt']);

        // Тот же момент, записанный в UTC: зал уже занят.
        $this->assertError(409, 'SESSION_ALREADY_OVERLAPS', 'POST', '/api/v1/sessions', $this->input('2030-01-01T15:00:00Z'));
    }

    public function testSessionCanStartRightAfterCleaning(): void
    {
        $this->createSession('2030-01-01T15:00:00Z');

        $this->assertError(409, 'SESSION_ALREADY_OVERLAPS', 'POST', '/api/v1/sessions', $this->input('2030-01-01T16:59:59Z'));
        $this->createSession('2030-01-01T17:00:00Z');
    }

    public function testUpdateReplacesSessionData(): void
    {
        $id = $this->createSession('2030-01-01T15:00:00Z');
        $otherHall = $this->send('POST', '/api/v1/halls', ['name' => 'Другой зал', 'rows' => [5]])['id'];
        $input = ['filmId' => self::UNKNOWN_ID, 'hallId' => $otherHall, 'startsAt' => '2030-01-02T10:00:00Z', 'price' => 50000];

        $updated = $this->send('PUT', '/api/v1/sessions/' . $id, $input, self::EDITOR);

        self::assertResponseStatusCodeSame(200);
        self::assertSame(['id' => $id] + $input, $updated);
        self::assertSame($updated, $this->send('GET', '/api/v1/sessions/' . $id));
        $audit = $this->send('GET', '/api/v1/audit/session/' . $id);
        self::assertSame([self::ADMIN, self::EDITOR], [$audit['createdBy'], $audit['updatedBy']]);
        // Прежнее время в прежнем зале освободилось.
        $this->createSession('2030-01-01T15:00:00Z');
    }

    public function testSessionDoesNotOverlapItselfWhenMoved(): void
    {
        $id = $this->createSession('2030-01-01T15:00:00Z');

        $updated = $this->send('PUT', '/api/v1/sessions/' . $id, $this->input('2030-01-01T15:30:00Z'));

        self::assertResponseStatusCodeSame(200);
        self::assertSame('2030-01-01T15:30:00Z', $updated['startsAt']);
    }

    public function testSessionCannotBeMovedOntoAnother(): void
    {
        $this->createSession('2030-01-01T15:00:00Z');
        $id = $this->createSession('2030-01-01T18:00:00Z');

        $this->assertError(409, 'SESSION_ALREADY_OVERLAPS', 'PUT', '/api/v1/sessions/' . $id, $this->input('2030-01-01T16:00:00Z'));

        self::assertSame('2030-01-01T18:00:00Z', $this->send('GET', '/api/v1/sessions/' . $id)['startsAt']);
    }

    public function testUpdateWithoutChangesKeepsLastEditor(): void
    {
        $id = $this->createSession('2030-01-01T15:00:00Z');

        $this->send('PUT', '/api/v1/sessions/' . $id, $this->input('2030-01-01T18:00:00+03:00'), self::EDITOR);

        self::assertResponseStatusCodeSame(200);
        $audit = $this->send('GET', '/api/v1/audit/session/' . $id);
        self::assertSame(self::ADMIN, $audit['updatedBy']);
        self::assertCount(1, $audit['history']);
    }

    public function testCancelRemovesSessionAndFreesHall(): void
    {
        $id = $this->createSession('2030-01-01T15:00:00Z');

        $this->send('DELETE', '/api/v1/sessions/' . $id, user: self::EDITOR);

        self::assertResponseStatusCodeSame(204);
        $this->assertError(404, 'SESSION_NOT_FOUND', 'GET', '/api/v1/sessions/' . $id);
        $this->createSession('2030-01-01T15:00:00Z');
        $entries = array_filter($this->send('GET', '/api/v1/audit/session')['items'], static fn (array $entry): bool => $entry['entityId'] === $id);
        self::assertSame(['delete', self::EDITOR], [reset($entries)['action'], reset($entries)['actor']]);
    }

    public function testSessionWithBookingsStaysAsIs(): void
    {
        $id = $this->createSession('2030-01-01T15:00:00Z');
        StubSessionBookings::$exist = true;

        $this->assertError(409, 'SESSION_HAS_BOOKINGS', 'PUT', '/api/v1/sessions/' . $id, $this->input('2030-01-01T18:00:00Z'));
        $this->assertError(409, 'SESSION_HAS_BOOKINGS', 'DELETE', '/api/v1/sessions/' . $id);

        self::assertSame('2030-01-01T15:00:00Z', $this->send('GET', '/api/v1/sessions/' . $id)['startsAt']);
    }

    public function testStartedSessionStaysAsIs(): void
    {
        $id = $this->createSession('2030-01-01T15:00:00Z');
        self::getContainer()->get(Connection::class)->executeStatement(
            "UPDATE cinema_session SET starts_at = now() - interval '1 minute' WHERE id = ?",
            [$id],
        );

        $this->assertError(409, 'SESSION_ALREADY_STARTED', 'PUT', '/api/v1/sessions/' . $id, $this->input('2030-01-01T18:00:00Z'));
        $this->assertError(409, 'SESSION_ALREADY_STARTED', 'DELETE', '/api/v1/sessions/' . $id);
    }

    /**
     * @param array<string, mixed> $changes
     */
    #[DataProvider('invalidInputs')]
    public function testUpdateChecksDataLikeCreation(int $status, string $error, array $changes): void
    {
        $id = $this->createSession('2030-01-01T15:00:00Z');
        $input = $changes + $this->input('2030-01-01T15:00:00Z');

        $this->assertError($status, $error, 'POST', '/api/v1/sessions', $input);
        $this->assertError($status, $error, 'PUT', '/api/v1/sessions/' . $id, $input);
    }

    /**
     * @return iterable<string, array{int, string, array<string, mixed>}>
     */
    public static function invalidInputs(): iterable
    {
        yield 'start in the past' => [422, 'INVALID_SESSION', ['startsAt' => '2020-01-01T15:00:00Z']];
        yield 'withdrawn film' => [422, 'INVALID_SESSION', ['filmId' => StubFilmProvider::WITHDRAWN_FILM_ID]];
        yield 'unknown hall' => [404, 'HALL_NOT_FOUND', ['hallId' => self::UNKNOWN_ID]];
        yield 'start without offset' => [422, 'VALIDATION_FAILED', ['startsAt' => '2030-01-01T15:00:00']];
        yield 'date that does not exist' => [422, 'VALIDATION_FAILED', ['startsAt' => '2030-13-45T15:00:00Z']];
        yield 'hall is null' => [422, 'VALIDATION_FAILED', ['hallId' => null]];
        yield 'free session' => [422, 'VALIDATION_FAILED', ['price' => 0]];
    }

    #[DataProvider('changes')]
    public function testUnknownSessionIsNotFound(string $method): void
    {
        foreach ([self::UNKNOWN_ID, 'abc'] as $id) {
            $this->assertError(404, 'SESSION_NOT_FOUND', $method, '/api/v1/sessions/' . $id, $this->input('2030-01-01T15:00:00Z'));
        }
    }

    #[DataProvider('changes')]
    public function testOnlyAdminChangesSessions(string $method): void
    {
        $id = $this->createSession('2030-01-01T15:00:00Z');

        $this->client->request($method, '/api/v1/sessions/' . $id);
        self::assertResponseStatusCodeSame(401);
        $this->client->request($method, '/api/v1/sessions/' . $id, server: ['HTTP_AUTHORIZATION' => 'Bearer ' . self::token(self::ADMIN, 'cashier')]);
        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @return iterable<array{string}>
     */
    public static function changes(): iterable
    {
        yield ['PUT'];
        yield ['DELETE'];
    }

    private function createSession(string $startsAt): string
    {
        $session = $this->send('POST', '/api/v1/sessions', $this->input($startsAt));
        self::assertResponseStatusCodeSame(201);

        return $session['id'];
    }

    /**
     * @return array<string, mixed>
     */
    private function input(string $startsAt): array
    {
        return ['filmId' => self::FILM, 'hallId' => $this->hall, 'startsAt' => $startsAt, 'price' => 45000];
    }

    /**
     * @param array<string, mixed>|null $body
     */
    private function assertError(int $status, string $error, string $method, string $uri, ?array $body = null): void
    {
        $response = $this->send($method, $uri, $body);
        self::assertSame([$status, $error], [$this->client->getResponse()->getStatusCode(), $response['error'] ?? null]);
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     */
    private function send(string $method, string $uri, ?array $body = null, string $user = self::ADMIN): array
    {
        $this->client->request(
            $method,
            $uri,
            server: ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . self::token($user, 'admin')],
            content: $body === null ? null : json_encode($body, \JSON_THROW_ON_ERROR),
        );

        return json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];
    }

    private static function token(string $userId, string $role): string
    {
        return JWT::encode(
            ['iss' => 'auth', 'sub' => $userId, 'role' => $role, 'iat' => time(), 'exp' => time() + 3600],
            (string) file_get_contents(dirname(__DIR__, 4) . '/var/jwt/private.pem'),
            'RS256',
        );
    }
}
