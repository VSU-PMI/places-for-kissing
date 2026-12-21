<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use App\Tests\Support\StubSessionProvider;
use Doctrine\DBAL\Connection;

final class AuditTest extends ApiTestCase
{
    private const string VIEWER = '01900000-0000-7000-8000-0000000000aa';
    private const string CASHIER = '01900000-0000-7000-8000-0000000000cc';
    private const string ADMIN = '01900000-0000-7000-8000-0000000000dd';

    public function testPaymentRequestRecordsCashierAsEditor(): void
    {
        $id = $this->book();

        $this->as(self::CASHIER, 'cashier')->request('POST', "/api/v1/bookings/$id/payment");
        self::assertResponseIsSuccessful();

        $audit = $this->audit('booking', $id);
        self::assertSame(self::VIEWER, $audit['createdBy']);
        self::assertSame(self::CASHIER, $audit['updatedBy']);
        self::assertSame(['create', 'update'], array_column($audit['history'], 'action'));
    }

    public function testExpiredBookingIsReleasedBySystem(): void
    {
        $expired = $this->book();
        self::getContainer()->get(Connection::class)->executeStatement(
            "SELECT set_config('audit.actor', '', false); UPDATE booking SET expires_at = now() - interval '1 minute'",
        );

        $next = $this->book();

        $audit = $this->audit('booking', $expired);
        self::assertSame('system', $audit['updatedBy']);
        $last = $audit['history'][array_key_last($audit['history'])];
        self::assertSame('system', $last['actor']);
        self::assertSame('expired', $last['changes']['status']['new']);
        // Новая бронь в той же транзакции записана уже на зрителя.
        self::assertSame(self::VIEWER, $this->audit('booking', $next)['createdBy']);
    }

    public function testUnknownRecordIsNotFound(): void
    {
        $this->as(self::ADMIN, 'admin');

        foreach (['01900000-0000-7000-8000-0000000000ff', 'abc'] as $id) {
            self::assertSame(404, $this->request('GET', "/api/v1/audit/booking/$id")->getStatusCode());
            self::assertSame('BOOKING_NOT_FOUND', $this->responseBody()['error']);
        }
    }

    private function as(string $userId, string $role): self
    {
        $this->client->setServerParameters(['HTTP_AUTHORIZATION' => 'Bearer ' . $this->bearer($userId, $role)]);

        return $this;
    }

    private function book(): string
    {
        $this->as(self::VIEWER, 'viewer')->request('POST', '/api/v1/bookings', [
            'sessionId' => StubSessionProvider::UPCOMING_SESSION_ID,
            'seats' => [['row' => 1, 'number' => 1]],
        ]);
        self::assertResponseStatusCodeSame(201);

        return $this->responseBody()['id'];
    }

    /**
     * @return array<string, mixed>
     */
    private function audit(string $type, string $id): array
    {
        $this->as(self::ADMIN, 'admin')->request('GET', "/api/v1/audit/$type/$id");
        self::assertResponseIsSuccessful();

        return $this->responseBody();
    }
}
