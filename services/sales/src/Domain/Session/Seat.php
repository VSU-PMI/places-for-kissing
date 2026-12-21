<?php

declare(strict_types=1);

namespace App\Domain\Session;

/**
 * Место в зале: ряд и номер в ряду.
 */
final readonly class Seat
{
    public function __construct(
        public int $row,
        public int $number,
    ) {
    }

    public function key(): string
    {
        return $this->row . ':' . $this->number;
    }
}
