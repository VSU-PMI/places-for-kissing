<?php

declare(strict_types=1);

namespace App\Infrastructure\Observability;

use Monolog\Formatter\JsonFormatter;
use Monolog\LogRecord;

final class EventJsonFormatter extends JsonFormatter
{
    public function format(LogRecord $record): string
    {
        return $this->toJson([
            'timestamp' => $record->datetime->format(DATE_RFC3339_EXTENDED),
            'level' => strtolower($record->level->getName()),
            ...$record->context,
        ], true) . "\n";
    }
}
