<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HallControllerTest extends WebTestCase
{
    public function testCreateAndListHall(): void
    {
        $client = self::createClient();
        $client->request('POST', '/api/v1/halls', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['name' => 'Зал тестовый', 'rows' => [8, 10, 12]], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);
        $hall = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame('Зал тестовый', $hall['name']);
        self::assertSame([8, 10, 12], $hall['rows']);
        $client->request('GET', '/api/v1/halls');
        self::assertResponseIsSuccessful();
        $list = json_decode((string) $client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertContains($hall['id'], array_column($list['items'], 'id'));
    }
}
