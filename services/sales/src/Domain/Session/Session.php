<?php

declare(strict_types=1);

namespace App\Domain\Session;

use Symfony\Component\Uid\Uuid;

/**
 * Сеанс глазами sales. Данные принадлежат scheduling, здесь они не сохраняются.
 */
final readonly class Session
{
    /**
     * @param list<Seat> $seats все места зала по ряду, затем по номеру
     */
    public function __construct(
        public Uuid $id,
        public \DateTimeImmutable $startsAt,
        public int $price,
        public array $seats,
    ) {
    }

    public function hasStarted(\DateTimeImmutable $now): bool
    {
        return $this->startsAt <= $now;
    }

    public function hasSeat(Seat $seat): bool
    {
        foreach ($this->seats as $existing) {
            if ($existing->key() === $seat->key()) {
                return true;
            }
        }

        return false;
    }
}
