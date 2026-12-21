<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use Firebase\JWT\JWT;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;

final class AuditControllerTest extends WebTestCase
{
    public function testCreationIsRecordedWithAuthor(): void
    {
        $client = self::createClient();
        $admin = Uuid::v4()->toRfc4122();
        $auth = ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . self::token('admin', $admin)];
        $client->request('POST', '/api/v1/films', server: $auth, content: json_encode(['title' => 'Фильм ' . Uuid::v4(), 'durationMinutes' => 90, 'description' => '', 'ageRating' => '12+', 'genreIds' => [], 'directorIds' => [], 'actorIds' => []], \JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);
        $id = json_decode((string) $client->getResponse()->getContent(), true)['id'];

        $client->request('GET', '/api/v1/audit/film/' . $id, server: $auth);
        self::assertResponseIsSuccessful();
        $audit = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame($admin, $audit['createdBy']);
        self::assertSame($admin, $audit['updatedBy']);
        self::assertSame('create', $audit['history'][0]['action']);
    }

    public function testJournalIsForAdminOnly(): void
    {
        $client = self::createClient();
        $client->request('GET', '/api/v1/audit/film', server: ['HTTP_AUTHORIZATION' => 'Bearer ' . self::token('viewer', Uuid::v4()->toRfc4122())]);
        self::assertResponseStatusCodeSame(403);
    }

    private static function token(string $role, string $userId): string
    {
        return JWT::encode(
            ['iss' => 'auth', 'sub' => $userId, 'role' => $role, 'iat' => time(), 'exp' => time() + 3600],
            (string) file_get_contents(dirname(__DIR__, 4) . '/var/jwt/private.pem'),
            'RS256',
        );
    }
}
