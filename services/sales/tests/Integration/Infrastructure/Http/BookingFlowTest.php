<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use App\Tests\Support\StubSessionProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Оплата, отмена, просмотр и поиск броней, продажа в кассе.
 */
final class BookingFlowTest extends ApiTestCase
{
    private const string VIEWER = '01900000-0000-7000-8000-0000000000aa';
    private const string OTHER_VIEWER = '01900000-0000-7000-8000-0000000000bb';
    private const string CASHIER = '01900000-0000-7000-8000-0000000000cc';
    private const string SESSION = StubSessionProvider::UPCOMING_SESSION_ID;

    public function testViewerPaysOwnBooking(): void
    {
        $id = $this->book([[1, 1], [1, 2]]);

        $response = $this->as(self::VIEWER)->request('POST', "/api/v1/bookings/$id/payment");

        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        $booking = $this->responseBody();
        self::assertSame('paid', $booking['status']);
        self::assertNull($booking['expiresAt']);
        self::assertSame('sold', $this->seatStatuses()['1:1']);
    }

    public function testRepeatedPaymentReturnsSameBooking(): void
    {
        $id = $this->book([[1, 1]]);
        $this->as(self::VIEWER)->request('POST', "/api/v1/bookings/$id/payment");

        $response = $this->as(self::VIEWER)->request('POST', "/api/v1/bookings/$id/payment");

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('paid', $this->responseBody()['status']);
    }

    public function testCashierPaysViewersBooking(): void
    {
        $id = $this->book([[1, 1]]);

        $response = $this->as(self::CASHIER, 'cashier')->request('POST', "/api/v1/bookings/$id/payment");

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('paid', $this->responseBody()['status']);
    }

    public function testViewerCannotSeeOrPayOthersBooking(): void
    {
        $id = $this->book([[1, 1]]);

        $this->assertError($this->as(self::OTHER_VIEWER)->request('GET', "/api/v1/bookings/$id"), 404, 'BOOKING_NOT_FOUND');
        $this->assertError($this->as(self::OTHER_VIEWER)->request('POST', "/api/v1/bookings/$id/payment"), 404, 'BOOKING_NOT_FOUND');
        $this->assertError($this->as(self::OTHER_VIEWER)->request('DELETE', "/api/v1/bookings/$id"), 404, 'BOOKING_NOT_FOUND');
        self::assertSame('held', $this->seatStatuses()['1:1']);
    }

    public function testExpiredBookingCannotBePaidAndIsShownAsExpired(): void
    {
        $id = $this->book([[1, 1]]);
        $this->expireAllBookings();

        $this->assertError($this->as(self::VIEWER)->request('POST', "/api/v1/bookings/$id/payment"), 409, 'BOOKING_EXPIRED');

        $this->as(self::VIEWER)->request('GET', "/api/v1/bookings/$id");
        self::assertSame('expired', $this->responseBody()['status']);
    }

    public function testBookingOnStartedSessionCannotBePaid(): void
    {
        $id = $this->book([[1, 1]]);
        $connection = self::getContainer()->get(EntityManagerInterface::class)->getConnection();
        $connection->executeStatement('UPDATE booking SET session_id = ?', [StubSessionProvider::STARTED_SESSION_ID]);

        $this->assertError($this->as(self::VIEWER)->request('POST', "/api/v1/bookings/$id/payment"), 409, 'SESSION_ALREADY_STARTED');
    }

    public function testCancellationFreesSeatsAndIsRepeatable(): void
    {
        $id = $this->book([[1, 1]]);

        self::assertSame(204, $this->as(self::VIEWER)->request('DELETE', "/api/v1/bookings/$id")->getStatusCode());
        self::assertSame(204, $this->as(self::VIEWER)->request('DELETE', "/api/v1/bookings/$id")->getStatusCode());

        self::assertSame('free', $this->seatStatuses()['1:1']);
        $this->as(self::VIEWER)->request('GET', "/api/v1/bookings/$id");
        self::assertSame('cancelled', $this->responseBody()['status']);
        // Освобождённое место можно забронировать снова.
        self::assertNotSame('', $this->book([[1, 1]]));
    }

    public function testCancelledBookingCannotBePaid(): void
    {
        $id = $this->book([[1, 1]]);
        $this->as(self::VIEWER)->request('DELETE', "/api/v1/bookings/$id");

        $this->assertError($this->as(self::VIEWER)->request('POST', "/api/v1/bookings/$id/payment"), 409, 'BOOKING_CANCELLED');
    }

    public function testPaidBookingCannotBeCancelled(): void
    {
        $id = $this->book([[1, 1]]);
        $this->as(self::VIEWER)->request('POST', "/api/v1/bookings/$id/payment");

        $this->assertError($this->as(self::VIEWER)->request('DELETE', "/api/v1/bookings/$id"), 409, 'BOOKING_ALREADY_PAID');
        self::assertSame('sold', $this->seatStatuses()['1:1']);
    }

    public function testUnknownBookingIsNotFound(): void
    {
        $this->as(self::VIEWER);

        $this->assertError($this->request('GET', '/api/v1/bookings/01900000-0000-7000-8000-0000000000ff'), 404, 'BOOKING_NOT_FOUND');
        $this->assertError($this->request('GET', '/api/v1/bookings/not-a-uuid'), 404, 'BOOKING_NOT_FOUND');
    }

    public function testAnonymousCannotPay(): void
    {
        $id = $this->book([[1, 1]]);
        $this->client->setServerParameters([]);

        $this->assertError($this->request('POST', "/api/v1/bookings/$id/payment"), 401, 'UNAUTHORIZED');
    }

    public function testCashierSellsSeatsImmediately(): void
    {
        $response = $this->as(self::CASHIER, 'cashier')->sell([[1, 1], [3, 12]]);

        self::assertSame(201, $response->getStatusCode(), (string) $response->getContent());
        $booking = $this->responseBody();
        self::assertSame('paid', $booking['status']);
        self::assertNull($booking['expiresAt']);
        self::assertSame(90000, $booking['totalPrice']);
        self::assertSame('sold', $this->seatStatuses()['3:12']);
    }

    public function testSoldSeatCannotBeSoldOrBookedAgain(): void
    {
        $this->as(self::CASHIER, 'cashier')->sell([[1, 1]]);

        $this->assertError($this->sell([[1, 1]]), 409, 'SEAT_ALREADY_TAKEN');
        $this->as(self::VIEWER);
        $this->assertError($this->bookRaw([[1, 1]]), 409, 'SEAT_ALREADY_TAKEN');
    }

    public function testCashierCannotSellHeldSeat(): void
    {
        $this->book([[1, 1]]);

        $this->assertError($this->as(self::CASHIER, 'cashier')->sell([[1, 1]]), 409, 'SEAT_ALREADY_TAKEN');
    }

    public function testViewerCannotSellInCashDesk(): void
    {
        $this->assertError($this->as(self::VIEWER)->sell([[1, 1]]), 403, 'FORBIDDEN');
    }

    public function testCashierFindsBookingByCode(): void
    {
        $id = $this->book([[1, 1]]);
        $this->as(self::VIEWER)->request('GET', "/api/v1/bookings/$id");
        $code = $this->responseBody()['code'];

        $response = $this->as(self::CASHIER, 'cashier')->request('GET', '/api/v1/bookings?code=' . strtolower($code));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([$id], array_column($this->responseBody()['items'], 'id'));
    }

    public function testUnknownCodeGivesEmptyList(): void
    {
        $this->as(self::CASHIER, 'cashier')->request('GET', '/api/v1/bookings?code=ZZZZZZ');

        self::assertSame([], $this->responseBody()['items']);
    }

    public function testCashierMustGiveCode(): void
    {
        $this->assertError($this->as(self::CASHIER, 'cashier')->request('GET', '/api/v1/bookings'), 422, 'VALIDATION_FAILED');
    }

    public function testViewerListsOwnBookingsNewestFirst(): void
    {
        $older = $this->book([[1, 1]]);
        $newer = $this->book([[1, 2]]);
        $this->as(self::OTHER_VIEWER);
        self::assertSame(201, $this->bookRaw([[2, 1]])->getStatusCode());
        // Время создания хранится до секунды: разводим брони явно, чтобы порядок не зависел от скорости теста.
        self::getContainer()->get(EntityManagerInterface::class)->getConnection()
            ->executeStatement("UPDATE booking SET created_at = created_at - interval '1 hour' WHERE id = ?", [$older]);

        $response = $this->as(self::VIEWER)->request('GET', '/api/v1/bookings');

        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        self::assertSame([$newer, $older], array_column($this->responseBody()['items'], 'id'));
    }

    public function testViewerListShowsCancelledAndExpiredBookings(): void
    {
        $cancelled = $this->book([[1, 1]]);
        $this->as(self::VIEWER)->request('DELETE', "/api/v1/bookings/$cancelled");
        $expired = $this->book([[1, 2]]);
        $this->expireAllBookings();

        $this->as(self::VIEWER)->request('GET', '/api/v1/bookings');

        $statuses = array_column($this->responseBody()['items'], 'status', 'id');
        self::assertSame(['cancelled', 'expired'], [$statuses[$cancelled], $statuses[$expired]]);
    }

    public function testViewerWithoutBookingsGetsEmptyList(): void
    {
        $this->book([[1, 1]]);

        $response = $this->as(self::OTHER_VIEWER)->request('GET', '/api/v1/bookings');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([], $this->responseBody()['items']);
    }

    public function testViewerFindsOnlyOwnBookingByCode(): void
    {
        $id = $this->book([[1, 1]]);
        $this->as(self::VIEWER)->request('GET', "/api/v1/bookings/$id");
        $code = $this->responseBody()['code'];

        $this->as(self::VIEWER)->request('GET', '/api/v1/bookings?code=' . strtolower($code));
        self::assertSame([$id], array_column($this->responseBody()['items'], 'id'));

        $this->as(self::OTHER_VIEWER)->request('GET', '/api/v1/bookings?code=' . $code);
        self::assertSame([], $this->responseBody()['items']);
    }

    public function testBlankCodeIsRejected(): void
    {
        $this->assertError($this->as(self::VIEWER)->request('GET', '/api/v1/bookings?code=%20'), 422, 'VALIDATION_FAILED');
    }

    public function testAnonymousCannotListBookings(): void
    {
        $this->client->setServerParameters([]);

        $this->assertError($this->request('GET', '/api/v1/bookings'), 401, 'UNAUTHORIZED');
    }

    private function as(string $userId, string $role = 'viewer'): self
    {
        $this->client->setServerParameters(['HTTP_AUTHORIZATION' => 'Bearer ' . $this->bearer($userId, $role)]);

        return $this;
    }

    /**
     * Зритель бронирует места, возвращает идентификатор брони.
     *
     * @param list<array{int, int}> $seats
     */
    private function book(array $seats): string
    {
        $this->as(self::VIEWER);
        $response = $this->bookRaw($seats);
        self::assertSame(201, $response->getStatusCode(), (string) $response->getContent());

        return $this->responseBody()['id'];
    }

    /**
     * @param list<array{int, int}> $seats
     */
    private function bookRaw(array $seats): Response
    {
        return $this->request('POST', '/api/v1/bookings', $this->seatsBody($seats));
    }

    /**
     * @param list<array{int, int}> $seats
     */
    private function sell(array $seats): Response
    {
        return $this->request('POST', '/api/v1/sales', $this->seatsBody($seats));
    }

    /**
     * @param list<array{int, int}> $seats
     *
     * @return array<string, mixed>
     */
    private function seatsBody(array $seats): array
    {
        return [
            'sessionId' => self::SESSION,
            'seats' => array_map(static fn (array $seat): array => ['row' => $seat[0], 'number' => $seat[1]], $seats),
        ];
    }

    private function expireAllBookings(): void
    {
        self::getContainer()->get(EntityManagerInterface::class)->getConnection()
            ->executeStatement("UPDATE booking SET expires_at = now() - interval '1 minute'");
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

    private function assertError(Response $response, int $status, string $code): void
    {
        self::assertSame($status, $response->getStatusCode(), (string) $response->getContent());
        self::assertSame($code, $this->responseBody()['error']);
    }
}
