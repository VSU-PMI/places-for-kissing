<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Scheduling;

use App\Domain\Session\Seat;
use App\Infrastructure\Scheduling\SchedulingClient;
use App\Infrastructure\Scheduling\SchedulingUnavailable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Uid\Uuid;

final class SchedulingClientTest extends TestCase
{
    private const string SESSION_ID = '0193a4b0-7c1e-7a2b-9c3d-4e5f60718293';
    private const string HALL_ID = '0193a4b0-8d2f-7b3c-ad4e-5f6071829304';

    public function testBuildsSessionWithSeatsFromHallRows(): void
    {
        $requested = [];
        $client = $this->client(function (string $method, string $url) use (&$requested): MockResponse {
            $requested[] = $method . ' ' . $url;

            return str_contains($url, '/sessions/')
                ? $this->json(['id' => self::SESSION_ID, 'filmId' => self::HALL_ID, 'hallId' => self::HALL_ID, 'startsAt' => '2026-12-25T18:00:00Z', 'price' => 45000])
                : $this->json(['id' => self::HALL_ID, 'name' => 'Зал 1', 'status' => 'active', 'rows' => [2, 3]]);
        });

        $session = $client->find(Uuid::fromString(self::SESSION_ID));

        self::assertNotNull($session);
        self::assertSame([
            'GET http://scheduling:8080/api/v1/sessions/' . self::SESSION_ID,
            'GET http://scheduling:8080/api/v1/halls/' . self::HALL_ID,
        ], $requested);
        self::assertEquals(new \DateTimeImmutable('2026-12-25T18:00:00Z'), $session->startsAt);
        self::assertSame(45000, $session->price);
        self::assertSame(['1:1', '1:2', '2:1', '2:2', '2:3'], array_map(static fn (Seat $seat): string => $seat->key(), $session->seats));
    }

    public function testUnknownSessionIsNull(): void
    {
        $client = $this->client(fn (): MockResponse => $this->json(['error' => 'SESSION_NOT_FOUND', 'message' => 'Session not found'], 404));

        self::assertNull($client->find(Uuid::fromString(self::SESSION_ID)));
    }

    public function testServerErrorMeansUnavailable(): void
    {
        $client = $this->client(fn (): MockResponse => $this->json(['error' => 'INTERNAL', 'message' => 'Boom'], 500));

        $this->expectException(SchedulingUnavailable::class);
        $client->find(Uuid::fromString(self::SESSION_ID));
    }

    public function testNetworkFailureMeansUnavailable(): void
    {
        $client = $this->client(static fn (): MockResponse => new MockResponse('', ['error' => 'Connection refused']));

        $this->expectException(SchedulingUnavailable::class);
        $client->find(Uuid::fromString(self::SESSION_ID));
    }

    public function testSessionWithUnknownHallMeansUnavailable(): void
    {
        $client = $this->client(fn (string $method, string $url): MockResponse => str_contains($url, '/sessions/')
            ? $this->json(['id' => self::SESSION_ID, 'filmId' => self::HALL_ID, 'hallId' => self::HALL_ID, 'startsAt' => '2026-12-25T18:00:00Z', 'price' => 45000])
            : $this->json(['error' => 'HALL_NOT_FOUND', 'message' => 'Hall not found'], 404));

        $this->expectException(SchedulingUnavailable::class);
        $client->find(Uuid::fromString(self::SESSION_ID));
    }

    public function testResponseOutsideContractMeansUnavailable(): void
    {
        $client = $this->client(fn (): MockResponse => $this->json(['id' => self::SESSION_ID, 'price' => '450']));

        $this->expectException(SchedulingUnavailable::class);
        $client->find(Uuid::fromString(self::SESSION_ID));
    }

    private function client(callable $responder): SchedulingClient
    {
        return new SchedulingClient(new MockHttpClient($responder), 'http://scheduling:8080/');
    }

    /**
     * @param array<string, mixed> $body
     */
    private function json(array $body, int $status = 200): MockResponse
    {
        return new MockResponse(json_encode($body, \JSON_THROW_ON_ERROR), [
            'http_code' => $status,
            'response_headers' => ['Content-Type' => 'application/json'],
        ]);
    }
}
