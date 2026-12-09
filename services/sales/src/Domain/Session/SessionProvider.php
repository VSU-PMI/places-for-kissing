<?php

declare(strict_types=1);

namespace App\Domain\Session;

use Symfony\Component\Uid\Uuid;

interface SessionProvider
{
    public function find(Uuid $id): ?Session;
}
