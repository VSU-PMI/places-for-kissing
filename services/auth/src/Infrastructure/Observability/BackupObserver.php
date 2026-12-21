<?php

declare(strict_types=1);

namespace App\Infrastructure\Observability;

use Monolog\Level;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final class BackupObserver
{
    private const array COMMANDS = ['app:export' => 'backup.export', 'app:restore' => 'backup.restore'];
    private \WeakMap $starts;

    public function __construct(private readonly EventLog $log)
    {
        $this->starts = new \WeakMap();
    }

    #[AsEventListener(event: ConsoleEvents::COMMAND, priority: 1024)]
    public function start(ConsoleCommandEvent $event): void
    {
        if (isset(self::COMMANDS[$event->getCommand()?->getName()])) {
            $this->starts[$event->getInput()] = hrtime(true);
        }
    }

    #[AsEventListener(event: ConsoleEvents::TERMINATE, priority: -1024)]
    public function finish(ConsoleTerminateEvent $event): void
    {
        $name = self::COMMANDS[$event->getCommand()?->getName()] ?? null;
        if ($name === null) {
            return;
        }
        $input = $event->getInput();
        $now = hrtime(true);
        $seconds = ($now - ($this->starts[$input] ?? $now)) / 1e9;
        unset($this->starts[$input]);
        $exitCode = $event->getExitCode();
        $this->log->record(
            $name,
            $exitCode === 0 ? Level::Info : Level::Error,
            RequestId::generate(),
            $seconds,
            $exitCode === 0 ? null : 'COMMAND_FAILED',
            ['exit_code' => $exitCode],
        );
    }
}
