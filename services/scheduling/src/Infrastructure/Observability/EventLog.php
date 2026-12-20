<?php

declare(strict_types=1);

namespace App\Infrastructure\Observability;

use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class EventLog
{
    private readonly Logger $logger;

    public function __construct(#[Autowire('%app.observability.service%')] private readonly string $service)
    {
        $handler = new StreamHandler('php://stderr');
        $handler->setFormatter(new EventJsonFormatter());
        $this->logger = new Logger('observability', [$handler]);
    }

    /** @param array<string, int|string> $dimensions */
    public function record(
        string $event,
        Level $level,
        string $requestId,
        float $seconds,
        ?string $errorCode = null,
        array $dimensions = [],
    ): void {
        try {
            $this->logger->log($level, $event, [
                'event' => $event,
                'outcome' => $errorCode === null ? 'success' : 'failure',
                'service' => $this->service,
                'request_id' => $requestId,
                'duration_ms' => round($seconds * 1000, 3),
                'error_code' => $errorCode,
            ] + $dimensions);
        } catch (\RuntimeException) {
            // Недоступный stderr не должен менять результат бизнес-операции.
        }
    }
}
