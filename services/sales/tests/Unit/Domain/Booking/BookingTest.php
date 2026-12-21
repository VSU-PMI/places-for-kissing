<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Booking;

use App\Domain\Booking\Booking;
use App\Domain\Booking\BookingAlreadyPaid;
use App\Domain\Booking\BookingCancelled;
use App\Domain\Booking\BookingExpired;
use App\Domain\Booking\BookingStatus;
use App\Domain\Session\Seat;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class BookingTest extends TestCase
{
    private \DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new \DateTimeImmutable('2026-12-10 12:00:00', new \DateTimeZone('UTC'));
    }

    public function testNewBookingIsHeldUntilExpiry(): void
    {
        $booking = $this->held();

        self::assertSame(BookingStatus::Held, $booking->effectiveStatus($this->now));
        self::assertSame(BookingStatus::Expired, $booking->effectiveStatus($this->now->modify('+15 minutes')));
    }

    public function testTotalPriceIsPricePerSeat(): void
    {
        self::assertSame(90000, $this->held([[1, 1], [1, 2]])->totalPrice());
    }

    public function testTicketsAreSortedByRowAndNumber(): void
    {
        $booking = $this->held([[2, 1], [1, 5], [1, 2]]);

        self::assertSame(
            ['1:2', '1:5', '2:1'],
            array_map(static fn ($ticket): string => $ticket->row() . ':' . $ticket->number(), $booking->tickets()),
        );
    }

    public function testBookingWithoutExpiryIsAlreadyPaid(): void
    {
        $booking = new Booking(Uuid::v7(), Uuid::v7(), Uuid::v7(), [new Seat(1, 1)], 45000, $this->now, null);

        self::assertSame(BookingStatus::Paid, $booking->status());
        self::assertNull($booking->expiresAt());
    }

    public function testPaymentMakesBookingPaidAndRemovesExpiry(): void
    {
        $booking = $this->held();

        $booking->pay($this->now->modify('+1 minute'));

        self::assertSame(BookingStatus::Paid, $booking->status());
        self::assertNull($booking->expiresAt());
        self::assertSame(BookingStatus::Paid, $booking->effectiveStatus($this->now->modify('+1 day')));
    }

    public function testRepeatedPaymentChangesNothing(): void
    {
        $booking = $this->held();
        $booking->pay($this->now);

        $booking->pay($this->now->modify('+1 day'));

        self::assertSame(BookingStatus::Paid, $booking->status());
    }

    public function testExpiredBookingCannotBePaid(): void
    {
        $this->expectException(BookingExpired::class);

        $this->held()->pay($this->now->modify('+15 minutes'));
    }

    public function testCancelledBookingCannotBePaid(): void
    {
        $booking = $this->held();
        $booking->cancel();

        $this->expectException(BookingCancelled::class);

        $booking->pay($this->now);
    }

    public function testCancellationReleasesTickets(): void
    {
        $booking = $this->held([[1, 1], [1, 2]]);

        $booking->cancel();

        self::assertSame(BookingStatus::Cancelled, $booking->status());
        foreach ($booking->tickets() as $ticket) {
            self::assertTrue((fn (): bool => $this->released)->call($ticket));
        }
    }

    public function testRepeatedCancellationChangesNothing(): void
    {
        $booking = $this->held();
        $booking->cancel();

        $booking->cancel();

        self::assertSame(BookingStatus::Cancelled, $booking->status());
    }

    public function testPaidBookingCannotBeCancelled(): void
    {
        $booking = $this->held();
        $booking->pay($this->now);

        $this->expectException(BookingAlreadyPaid::class);

        $booking->cancel();
    }

    /**
     * @param non-empty-list<array{int, int}> $seats
     */
    private function held(array $seats = [[1, 1]]): Booking
    {
        return new Booking(
            Uuid::v7(),
            Uuid::v7(),
            Uuid::v7(),
            array_map(static fn (array $seat): Seat => new Seat($seat[0], $seat[1]), $seats),
            45000,
            $this->now,
            $this->now->modify('+15 minutes'),
        );
    }
}
