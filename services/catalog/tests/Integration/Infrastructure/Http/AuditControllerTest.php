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

    public function testChangingGenresAndActorsRecordsEditor(): void
    {
        $client = self::createClient();
        $author = Uuid::v4()->toRfc4122();
        $editor = Uuid::v4()->toRfc4122();
        $send = static function (string $method, string $url, string $user, ?array $body = null) use ($client): array {
            $client->request($method, $url, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer ' . self::token('admin', $user)], content: $body === null ? null : json_encode($body, \JSON_THROW_ON_ERROR));
            self::assertResponseIsSuccessful((string) $client->getResponse()->getContent());

            return json_decode((string) $client->getResponse()->getContent(), true);
        };
        $film = ['title' => 'Фильм ' . Uuid::v4(), 'durationMinutes' => 90, 'description' => '', 'ageRating' => '12+', 'genreIds' => [], 'directorIds' => [], 'actorIds' => []];
        $id = $send('POST', '/api/v1/films', $author, $film)['id'];
        $genre = $send('POST', '/api/v1/genres', $author, ['name' => 'Жанр ' . Uuid::v4()])['id'];
        $actor = $send('POST', '/api/v1/people', $author, ['name' => 'Актёр ' . Uuid::v4()])['id'];

        $send('PUT', '/api/v1/films/' . $id, $editor, ['genreIds' => [$genre], 'actorIds' => [$actor]] + $film);

        $audit = $send('GET', '/api/v1/audit/film/' . $id, $editor);
        self::assertSame($author, $audit['createdBy']);
        self::assertSame($editor, $audit['updatedBy']);
        $changed = array_merge(...array_map(static fn (array $entry): array => array_keys($entry['changes']), $audit['history']));
        self::assertContains('film_genre', $changed);
        self::assertContains('film_person', $changed);
    }

    public function testUnknownFilmIsNotFound(): void
    {
        $client = self::createClient();
        foreach ([Uuid::v4()->toRfc4122(), 'abc'] as $id) {
            $client->request('GET', '/api/v1/audit/film/' . $id, server: ['HTTP_AUTHORIZATION' => 'Bearer ' . self::token('admin', Uuid::v4()->toRfc4122())]);
            self::assertResponseStatusCodeSame(404);
        }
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
