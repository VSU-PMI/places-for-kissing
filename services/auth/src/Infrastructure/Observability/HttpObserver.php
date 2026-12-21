<?php

declare(strict_types=1);

namespace App\Infrastructure\Observability;

use Monolog\Level;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final readonly class HttpObserver
{
    public const string ERROR_CODE = '_observability_error_code';

    private const array WRITES = ['POST', 'PUT', 'PATCH', 'DELETE'];
    private const array READS = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(private EventLog $log, private HttpMetrics $metrics)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 1024)]
    public function start(RequestEvent $event): void
    {
        if ($event->isMainRequest()) {
            $request = $event->getRequest();
            $request->attributes->set('_observability_start', hrtime(true));
            $request->attributes->remove(self::ERROR_CODE);
            RequestId::get($request);
        }
    }

    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -1024)]
    public function finish(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $response = $event->getResponse();
        $id = RequestId::get($request);
        $response->headers->set(RequestId::HEADER, $id);
        if ($request->getPathInfo() === '/metrics') {
            return;
        }

        $now = hrtime(true);
        $seconds = ($now - $request->attributes->get('_observability_start', $now)) / 1e9;
        $route = $request->attributes->get('_route');
        $route = is_string($route) && preg_match('/\A[A-Za-z0-9_.-]+\z/', $route) === 1 ? $route : 'unmatched';
        $method = $request->getMethod();
        $write = in_array($method, self::WRITES, true);
        $method = $write || in_array($method, self::READS, true) ? $method : 'OTHER';
        $status = $response->getStatusCode();
        $dimensions = ['route' => $route, 'method' => $method, 'status' => $status];

        if ($write || $status >= 400) {
            $errorCode = $status >= 400 ? $request->attributes->get(self::ERROR_CODE, 'HTTP_' . $status) : null;
            $level = $status >= 500 ? Level::Error : ($status >= 400 ? Level::Warning : Level::Info);
            $this->log->record('http.' . $route, $level, $id, $seconds, $errorCode, $dimensions);
        }
        try {
            $this->metrics->observe($route, $method, $status, $seconds);
        } catch (\RuntimeException | \JsonException) {
            $this->log->record('http.metrics', Level::Error, $id, $seconds, 'METRICS_WRITE_FAILED');
        }
    }
}
