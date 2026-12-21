<?php

declare(strict_types=1);

namespace App\Domain\Hall;

enum HallStatus: string
{
    case Active = 'active';
    case Retired = 'retired';
}
