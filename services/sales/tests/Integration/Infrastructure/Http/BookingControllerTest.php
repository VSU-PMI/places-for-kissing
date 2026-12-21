<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use App\Domain\Session\Session;
use App\Domain\Session\SessionProvider;
use App\Infrastructure\Scheduling\SchedulingUnavailable;
use App\Tests\Support\StubSessionProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class BookingControllerTest extends ApiTestCase
{
    private const string VIEWER_ID = '01900000-0000-7000-8000-0000000000aa';
    private const string SESSION = StubSessionProvider::UPCOMING_SESSION_ID;

    public function testAllSeatsAreFreeAtFirst(): void
    {
        $statuses = $this->seatStatuses();

        self::assertCount(30, $statuses);
        self::assertSame(['free'], array_values(array_unique($statuses)));
    }

    public function testUnknownSessionHasNoSeats(): void
    {
        $response = $this->request('GET', '/api/v1/sessions/01900000-0000-7000-8000-0000000000ff/seats');

        $this->assertError($response, 404, 'SESSION_NOT_FOUND');
    }

    public function testUnavailableSchedulingIsReportedAs503(): void
    {
        self::getContainer()->set(SessionProvider::class, new class implements SessionProvider {
            public function find(Uuid $id): ?Session
            {
                throw new SchedulingUnavailable();
            }
        });

        $response = $this->request('GET', '/api/v1/sessions/' . self::SESSION . '/seats');

        $this->assertError($response, 503, 'SCHEDULING_UNAVAILABLE');
    }

    public function testBookingHoldsSeats(): void
    {
        $response = $this->book([[2, 5], [1, 1]]);

        self::assertSame(201, $response->getStatusCode(), (string) $response->getContent());
        $booking = $this->responseBody();
        self::assertSame('held', $booking['status']);
        self::assertSame(90000, $booking['totalPrice']);
        self::assertSame([1, 2], array_column($booking['tickets'], 'row'));

        $statuses = $this->seatStatuses();
        self::assertSame('held', $statuses['1:1']);
        self::assertSame('held', $statuses['2:5']);
        self::assertSame('free', $statuses['1:2']);
    }

    public function testTakenSeatCannotBeBookedAndNothingElseIsHeld(): void
    {
        $this->book([[1, 2]]);

        $response = $this->book([[1, 1], [1, 2]]);

        $this->assertError($response, 409, 'SEAT_ALREADY_TAKEN');
        self::assertSame('free', $this->seatStatuses()['1:1']);
    }

    public function testExpiredBookingFreesSeats(): void
    {
        $this->book([[1, 1]]);
        self::getContainer()->get(EntityManagerInterface::class)->getConnection()
            ->executeStatement("UPDATE booking SET expires_at = now() - interval '1 minute'");

        self::assertSame('free', $this->seatStatuses()['1:1']);
        self::assertSame(201, $this->book([[1, 1]])->getStatusCode());
    }

    public function testOccupiedSeatsAreCountedWithoutScheduling(): void
    {
        $this->book([[1, 1], [1, 2]]);
        // Подменить сервис можно только в новом контейнере, пока его никто не использовал.
        self::ensureKernelShutdown();
        $this->client = self::createClient();
        self::getContainer()->set(SessionProvider::class, new class implements SessionProvider {
            public function find(Uuid $id): ?Session
            {
                throw new SchedulingUnavailable();
            }
        });

        self::assertSame(2, $this->occupiedSeats(self::SESSION));
        self::assertSame(0, $this->occupiedSeats('01900000-0000-7000-8000-0000000000ff'));
        $this->assertError($this->request('GET', '/api/v1/sessions/abc/occupied-seats'), 404, 'SESSION_NOT_FOUND');
    }

    public function testExpiredBookingDoesNotOccupySeats(): void
    {
        $this->book([[1, 1]]);
        self::getContainer()->get(EntityManagerInterface::class)->getConnection()
            ->executeStatement("UPDATE booking SET expires_at = now() - interval '1 minute'");

        self::assertSame(0, $this->occupiedSeats(self::SESSION));
    }

    public function testStartedSessionCannotBeBooked(): void
    {
        $response = $this->book([[1, 1]], sessionId: StubSessionProvider::STARTED_SESSION_ID);

        $this->assertError($response, 409, 'SESSION_ALREADY_STARTED');
    }

    public function testSeatMustExistInHall(): void
    {
        $this->assertError($this->book([[1, 9]]), 422, 'SEAT_NOT_FOUND');
    }

    public function testSeatsMustBeUnique(): void
    {
        $this->assertError($this->book([[1, 1], [1, 1]]), 422, 'VALIDATION_FAILED');
    }

    public function testSeatsAreRequired(): void
    {
        $this->assertError($this->book([]), 422, 'VALIDATION_FAILED');
    }

    public function testBrokenJsonIsRejected(): void
    {
        $this->client->setServerParameters(['HTTP_AUTHORIZATION' => 'Bearer ' . $this->bearer(self::VIEWER_ID, 'viewer')]);

        $this->assertError($this->request('POST', '/api/v1/bookings', '{'), 400, 'MALFORMED_REQUEST');
    }

    public function testAnonymousCannotBook(): void
    {
        $response = $this->request('POST', '/api/v1/bookings', ['sessionId' => self::SESSION, 'seats' => []]);

        $this->assertError($response, 401, 'UNAUTHORIZED');
    }

    public function testCashierCannotBook(): void
    {
        $this->assertError($this->book([[1, 1]], role: 'cashier'), 403, 'FORBIDDEN');
    }

    /**
     * @param list<array{int, int}> $seats
     */
    private function book(array $seats, string $sessionId = self::SESSION, string $role = 'viewer'): Response
    {
        $this->client->setServerParameters(['HTTP_AUTHORIZATION' => 'Bearer ' . $this->bearer(self::VIEWER_ID, $role)]);

        return $this->request('POST', '/api/v1/bookings', [
            'sessionId' => $sessionId,
            'seats' => array_map(static fn (array $seat): array => ['row' => $seat[0], 'number' => $seat[1]], $seats),
        ]);
    }

    /**
     * @return array<string, string> «ряд:место» → статус
     */
    private function seatStatuses(): array
    {
        $this->request('GET', '/api/v1/sessions/' . self::SESSION . '/seats');

        $statuses = [];
        foreach ($this->responseBody()['items'] as $seat) {
            $statuses[$seat['row'] . ':' . $seat['number']] = $seat['status'];
        }

        return $statuses;
    }

    private function occupiedSeats(string $sessionId): int
    {
        self::assertSame(200, $this->request('GET', '/api/v1/sessions/' . $sessionId . '/occupied-seats')->getStatusCode());

        return $this->responseBody()['count'];
    }

    private function assertError(Response $response, int $status, string $code): void
    {
        self::assertSame($status, $response->getStatusCode(), (string) $response->getContent());
        self::assertSame($code, $this->responseBody()['error']);
    }
}
