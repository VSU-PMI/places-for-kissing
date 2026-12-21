<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\Booking\Booking;
use App\Domain\Booking\Ticket;

/**
 * Бронь по схеме Booking из contracts/sales.yaml.
 */
final class BookingResponse
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(Booking $booking): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        return [
            'id' => $booking->id()->toRfc4122(),
            'code' => $booking->code(),
            'sessionId' => $booking->sessionId()->toRfc4122(),
            'status' => $booking->effectiveStatus($now)->value,
            'expiresAt' => self::utc($booking->expiresAt()),
            'totalPrice' => $booking->totalPrice(),
            'tickets' => array_map(static fn (Ticket $ticket): array => [
                'id' => $ticket->id()->toRfc4122(),
                'row' => $ticket->row(),
                'number' => $ticket->number(),
                'price' => $ticket->price(),
            ], $booking->tickets()),
            'createdAt' => self::utc($booking->createdAt()),
        ];
    }

    /**
     * Из базы время приходит в часовом поясе соединения, в ответе всегда UTC с буквой Z.
     */
    private static function utc(?\DateTimeImmutable $time): ?string
    {
        return $time?->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
