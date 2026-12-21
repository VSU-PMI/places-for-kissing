<?php

declare(strict_types=1);

namespace App\Application\GetUser;

use Symfony\Component\Uid\Uuid;

final readonly class GetUser
{
    public function __construct(
        public Uuid $id,
    ) {
    }
}
