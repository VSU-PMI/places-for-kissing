<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use App\Domain\User\Role;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class AuthControllerTest extends ApiTestCase
{
    public function testRegistersViewer(): void
    {
        $response = $this->request('POST', '/api/v1/auth/register', ['login' => 'moviefan', 'password' => 's3cret-pass']);

        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $body = $this->responseBody();
        self::assertSame('moviefan', $body['login']);
        self::assertSame('viewer', $body['role']);
        self::assertTrue(Uuid::isValid($body['id']));
    }

    public function testRejectsDuplicateLogin(): void
    {
        $this->request('POST', '/api/v1/auth/register', ['login' => 'moviefan', 'password' => 's3cret-pass']);
        $response = $this->request('POST', '/api/v1/auth/register', ['login' => 'MovieFan', 'password' => 'other-pass']);

        self::assertSame(Response::HTTP_CONFLICT, $response->getStatusCode());
        self::assertSame('LOGIN_ALREADY_TAKEN', $this->responseBody()['error']);
    }

    public function testRejectsShortPassword(): void
    {
        $response = $this->request('POST', '/api/v1/auth/register', ['login' => 'moviefan', 'password' => 'short']);

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertSame('VALIDATION_FAILED', $this->responseBody()['error']);
    }

    public function testRejectsMalformedBody(): void
    {
        $response = $this->request('POST', '/api/v1/auth/register', '[]');

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
        self::assertSame('MALFORMED_REQUEST', $this->responseBody()['error']);
    }

    public function testLogsInWithValidCredentials(): void
    {
        $this->request('POST', '/api/v1/auth/register', ['login' => 'moviefan', 'password' => 's3cret-pass']);

        $response = $this->request('POST', '/api/v1/auth/login', ['login' => 'moviefan', 'password' => 's3cret-pass']);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        $body = $this->responseBody();
        self::assertNotEmpty($body['token']);
        self::assertSame('moviefan', $body['user']['login']);
        self::assertSame('viewer', $body['user']['role']);
    }

    public function testRejectsWrongPassword(): void
    {
        $this->request('POST', '/api/v1/auth/register', ['login' => 'moviefan', 'password' => 's3cret-pass']);

        $response = $this->request('POST', '/api/v1/auth/login', ['login' => 'moviefan', 'password' => 'wrong-pass']);

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('INVALID_CREDENTIALS', $this->responseBody()['error']);
    }

    public function testRejectsUnknownLogin(): void
    {
        $response = $this->request('POST', '/api/v1/auth/login', ['login' => 'nobody', 'password' => 's3cret-pass']);

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('INVALID_CREDENTIALS', $this->responseBody()['error']);
    }

    public function testMeReturnsCurrentUser(): void
    {
        $this->request('POST', '/api/v1/auth/register', ['login' => 'moviefan', 'password' => 's3cret-pass']);
        $this->request('POST', '/api/v1/auth/login', ['login' => 'moviefan', 'password' => 's3cret-pass']);
        $token = $this->responseBody()['token'];

        $this->client->setServerParameters(['HTTP_AUTHORIZATION' => 'Bearer ' . $token]);
        $response = $this->request('GET', '/api/v1/auth/me');

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('moviefan', $this->responseBody()['login']);
    }

    public function testMeRejectsMissingToken(): void
    {
        $response = $this->request('GET', '/api/v1/auth/me');

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('UNAUTHORIZED', $this->responseBody()['error']);
    }

    public function testMeReportsUnknownUser(): void
    {
        // Токен подписан верно, но пользователя с таким id в базе нет.
        $this->client->setServerParameters($this->authHeader(Role::Viewer, Uuid::v7()));
        $response = $this->request('GET', '/api/v1/auth/me');

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        self::assertSame('USER_NOT_FOUND', $this->responseBody()['error']);
    }
}
