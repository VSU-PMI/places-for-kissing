<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use Firebase\JWT\JWT;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

final class HallControllerTest extends WebTestCase
{
    public function testCreateAndListHall(): void
    {
        $client = self::createClient();
        $client->request('POST', '/api/v1/halls', server: $this->authServer('admin'), content: json_encode(['name' => 'Зал тестовый', 'rows' => [8, 10, 12]], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);
        $hall = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Зал тестовый', $hall['name']);
        self::assertSame([8, 10, 12], $hall['rows']);
        $client->request('GET', '/api/v1/halls');
        self::assertResponseIsSuccessful();
        $list = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains($hall['id'], array_column($list['items'], 'id'));
    }

    public function testCreateWithoutTokenIsUnauthorized(): void
    {
        $client = self::createClient();
        $client->request('POST', '/api/v1/halls', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['name' => 'Зал', 'rows' => [5]], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(401);
    }

    public function testCreateAsViewerIsForbidden(): void
    {
        $client = self::createClient();
        $client->request('POST', '/api/v1/halls', server: $this->authServer('viewer'), content: json_encode(['name' => 'Зал', 'rows' => [5]], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(403);
    }

    /**
     * Заголовки запроса с access-токеном нужной роли.
     *
     * @return array<string, string>
     */
    private function authServer(string $role): array
    {
        return ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . self::token($role)];
    }

    /**
     * Подписывает тестовый токен приватным ключом из пары, созданной в tests/bootstrap.php.
     */
    private static function token(string $role): string
    {
        $now = time();

        return JWT::encode(
            ['iss' => 'auth', 'sub' => Uuid::v4()->toRfc4122(), 'role' => $role, 'iat' => $now, 'exp' => $now + 3600],
            (string) file_get_contents(dirname(__DIR__, 4) . '/var/jwt/private.pem'),
            'RS256',
        );
    }
}
