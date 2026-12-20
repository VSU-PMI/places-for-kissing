<?php

declare(strict_types=1);

namespace App\Infrastructure\Scheduling;

/**
 * scheduling не ответил или ответил не по контракту: 503 SCHEDULING_UNAVAILABLE.
 */
final class SchedulingUnavailable extends \RuntimeException
{
    public function __construct(string $message = 'Scheduling service is unavailable', ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
