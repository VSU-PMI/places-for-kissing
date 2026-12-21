<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use Symfony\Component\Uid\Uuid;

final readonly class Actor
{
    public function __construct(
        public Uuid $id,
        public string $role,
    ) {
    }

    public function isCashier(): bool
    {
        return $this->role === 'cashier';
    }

    /**
     * Чьи брони доступны: кассиру все (null), зрителю только его.
     */
    public function ownerFilter(): ?Uuid
    {
        return $this->isCashier() ? null : $this->id;
    }
}
