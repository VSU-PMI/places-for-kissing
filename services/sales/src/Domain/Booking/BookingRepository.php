<?php

declare(strict_types=1);

namespace App\Domain\Booking;

use Symfony\Component\Uid\Uuid;

interface BookingRepository
{
    /**
     * Сохраняет бронь, заранее освобождая места просроченных броней этого сеанса.
     *
     * @throws SeatAlreadyTaken если хотя бы одно место занято; тогда не сохраняется ничего
     */
    public function add(Booking $booking): void;

    /**
     * @return array<string, BookingStatus> занятые места: ключ Seat::key(), значение Held или Paid
     */
    public function occupiedSeats(Uuid $sessionId, \DateTimeImmutable $now): array;
}
