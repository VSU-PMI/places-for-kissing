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
}
