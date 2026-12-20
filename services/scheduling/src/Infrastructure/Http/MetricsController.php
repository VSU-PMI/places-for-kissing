<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Infrastructure\Observability\EventLog;
use App\Infrastructure\Observability\HttpMetrics;
use App\Infrastructure\Observability\RequestId;
use Monolog\Level;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MetricsController
{
    #[Route('/metrics', name: 'metrics', methods: ['GET'])]
    public function __invoke(Request $request, HttpMetrics $metrics, EventLog $log): Response
    {
        try {
            return new Response($metrics->render(), headers: ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8']);
        } catch (\RuntimeException | \JsonException) {
            $log->record('http.metrics', Level::Error, RequestId::get($request), 0.0, 'METRICS_READ_FAILED');

            return new Response('', Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }
}
