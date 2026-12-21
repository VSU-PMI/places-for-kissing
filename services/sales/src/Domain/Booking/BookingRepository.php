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

    public function find(Uuid $id): ?Booking;

    public function findByCode(string $code): ?Booking;

    /**
     * @return list<Booking> брони пользователя, новые сверху
     */
    public function findByUser(Uuid $userId): array;

    /**
     * Применяет изменение к брони в транзакции, заблокировав её строку: две оплаты или оплата
     * с отменой одной брони выполняются по очереди. Если $change бросает исключение, ничего не сохраняется.
     *
     * @param callable(Booking): void $change
     *
     * @throws BookingNotFound
     */
    public function modify(Uuid $id, callable $change): Booking;
}
