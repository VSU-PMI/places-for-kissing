<?php

declare(strict_types=1);

namespace App\Tests\Integration\Infrastructure\Http;

use App\Domain\Booking\Booking;
use App\Domain\Session\Seat;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

final class AuditTest extends ApiTestCase
{
    public function testPaymentIsRecordedWithEditor(): void
    {
        $viewer = Uuid::v4()->toRfc4122();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        self::getContainer()->get(Connection::class)->executeStatement('TRUNCATE audit_log');
        $now = new \DateTimeImmutable();
        $booking = new Booking(Uuid::v7(), Uuid::v7(), Uuid::fromString($viewer), [new Seat(1, 1)], 100, $now, $now->modify('+1 hour'));
        $em->persist($booking);
        $em->flush();

        $cashier = Uuid::v4()->toRfc4122();
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer ' . $this->bearer($cashier, 'admin'));
        self::getContainer()->get(Connection::class)->executeQuery("SELECT set_config('audit.actor', ?, false)", [$cashier]);
        $booking->pay($now);
        self::getContainer()->get(EntityManagerInterface::class)->flush();

        $this->request('GET', '/api/v1/audit/booking/' . $booking->id());
        $audit = $this->responseBody();
        self::assertSame('system', $audit['createdBy']);
        self::assertSame($cashier, $audit['updatedBy']);
        self::assertSame(['create', 'update'], array_column($audit['history'], 'action'));
    }
}
