<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use Firebase\JWT\JWT;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Создание сеансов. Сеанс в тестах занимает зал на 2 часа: фильм 105 минут и уборка 15.
 */
final class SessionControllerTest extends WebTestCase
{
    private const string ADMIN = '01900000-0000-7000-8000-0000000000dd';
    private const string FILM = '01900000-0000-7000-8000-0000000000f1';

    private KernelBrowser $client;
    private string $hall;

    protected function setUp(): void
    {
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
