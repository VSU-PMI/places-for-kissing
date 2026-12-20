<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

/**
 * Доступ к каталогу: чтение (GET) открыто, изменения требуют access-токен с ролью admin.
 * Проверка роли стоит первой в действии, поэтому для 401/403 данные можно не заводить.
 * Каждый ответ дополнительно сверяется с contracts/catalog.yaml (см. ApiTestCase::request).
 */
final class AuthorizationTest extends ApiTestCase
{
    private const string SOME_ID = '0193a5b0-1a2b-7c3d-8e4f-5a6b7c8d9e99';

    public function testReadIsOpenWithoutToken(): void
    {
        $response = $this->requestAnonymous('GET', '/api/v1/films');

        self::assertSame(200, $response->getStatusCode());
    }

    public function testCreateGenreWithoutTokenIsUnauthorized(): void
    {
        $response = $this->requestAnonymous('POST', '/api/v1/genres', ['name' => 'Боевик']);

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('UNAUTHORIZED', $this->responseBody()['error']);
    }

    public function testCreateGenreWithBrokenTokenIsUnauthorized(): void
    {
        $response = $this->request('POST', '/api/v1/genres', ['name' => 'Боевик'], 'not-a-jwt');

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('UNAUTHORIZED', $this->responseBody()['error']);
    }

    public function testCreateGenreAsViewerIsForbidden(): void
    {
        $response = $this->request('POST', '/api/v1/genres', ['name' => 'Боевик'], $this->token('viewer'));

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('FORBIDDEN', $this->responseBody()['error']);
    }

    public function testCreatePersonAsCashierIsForbidden(): void
    {
        $response = $this->request('POST', '/api/v1/people', ['name' => 'Квентин Тарантино'], $this->token('cashier'));

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('FORBIDDEN', $this->responseBody()['error']);
    }

    public function testChangeFilmStatusWithoutTokenIsUnauthorized(): void
    {
        $response = $this->requestAnonymous('PUT', '/api/v1/films/' . self::SOME_ID . '/status', ['status' => 'withdrawn']);

        self::assertSame(401, $response->getStatusCode());
        self::assertSame('UNAUTHORIZED', $this->responseBody()['error']);
    }

    public function testDeletePersonAsViewerIsForbidden(): void
    {
        $response = $this->request('DELETE', '/api/v1/people/' . self::SOME_ID, token: $this->token('viewer'));

        self::assertSame(403, $response->getStatusCode());
        self::assertSame('FORBIDDEN', $this->responseBody()['error']);
    }

    public function testAdminTokenPassesTheGuard(): void
    {
        // С токеном администратора охрана пропускает — дальше обычная работа действия (создание жанра).
        $response = $this->request('POST', '/api/v1/genres', ['name' => 'Боевик'], $this->token('admin'));

        self::assertSame(201, $response->getStatusCode());
    }
}
