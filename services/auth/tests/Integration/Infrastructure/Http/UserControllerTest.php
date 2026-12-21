<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use App\Domain\User\Role;
use Symfony\Component\HttpFoundation\Response;

final class UserControllerTest extends ApiTestCase
{
    public function testAdminCreatesCashier(): void
    {
        $this->client->setServerParameters($this->authHeader(Role::Admin));
        $response = $this->request('POST', '/api/v1/users', ['login' => 'boxoffice1', 'password' => 's3cret-pass', 'role' => 'cashier']);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $body = $this->responseBody();
        self::assertSame('boxoffice1', $body['login']);
        self::assertSame('cashier', $body['role']);
    }

    public function testRejectsMissingToken(): void
    {
        $response = $this->request('POST', '/api/v1/users', ['login' => 'boxoffice1', 'password' => 's3cret-pass', 'role' => 'cashier']);

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('UNAUTHORIZED', $this->responseBody()['error']);
    }

    public function testRejectsNonAdmin(): void
    {
        $this->client->setServerParameters($this->authHeader(Role::Viewer));
        $response = $this->request('POST', '/api/v1/users', ['login' => 'boxoffice1', 'password' => 's3cret-pass', 'role' => 'cashier']);

        self::assertSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertSame('FORBIDDEN', $this->responseBody()['error']);
    }

    public function testRejectsDuplicateLogin(): void
    {
        $this->client->setServerParameters($this->authHeader(Role::Admin));
        $this->request('POST', '/api/v1/users', ['login' => 'boxoffice1', 'password' => 's3cret-pass', 'role' => 'cashier']);
        $response = $this->request('POST', '/api/v1/users', ['login' => 'BoxOffice1', 'password' => 'other-pass', 'role' => 'admin']);

        self::assertSame(Response::HTTP_CONFLICT, $response->getStatusCode());
        self::assertSame('LOGIN_ALREADY_TAKEN', $this->responseBody()['error']);
    }

    public function testRejectsInvalidRole(): void
    {
        $this->client->setServerParameters($this->authHeader(Role::Admin));
        $response = $this->request('POST', '/api/v1/users', ['login' => 'boxoffice1', 'password' => 's3cret-pass', 'role' => 'superuser']);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertSame('VALIDATION_FAILED', $this->responseBody()['error']);
    }

    public function testRejectsMalformedBody(): void
    {
        $this->client->setServerParameters($this->authHeader(Role::Admin));
        $response = $this->request('POST', '/api/v1/users', '[]');

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertSame('MALFORMED_REQUEST', $this->responseBody()['error']);
    }
}
