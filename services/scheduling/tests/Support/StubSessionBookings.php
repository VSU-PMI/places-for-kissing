<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Session\SessionBookings;
use Symfony\Component\Uid\Uuid;

/**
 * Замена sales в тестах (config/services.yaml, when@test).
 */
final class StubSessionBookings implements SessionBookings
{
    /** Статическое поле, потому что между запросами теста контейнер пересоздаётся. */
    public static bool $exist = false;

    public function existFor(Uuid $sessionId): bool
    {
        return self::$exist;
    }
}
