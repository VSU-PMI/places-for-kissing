<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\Hall\HallNotFound;
use App\Domain\Session\InvalidSession;
use App\Domain\Session\SessionAlreadyOverlaps;
use App\Domain\Session\SessionAlreadyStarted;
use App\Domain\Session\SessionHasBookings;
use App\Domain\Session\SessionNotFound;
use App\Infrastructure\Catalog\CatalogUnavailable;
use App\Infrastructure\Catalog\FilmNotFound;
use App\Infrastructure\Observability\HttpObserver;
use App\Infrastructure\Sales\SalesUnavailable;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class ApiExceptionListener
{
    private const array ERRORS = [
        MalformedRequest::class => [400, 'MALFORMED_REQUEST'],
        ValidationFailed::class => [422, 'VALIDATION_FAILED'],
        Unauthorized::class => [401, 'UNAUTHORIZED'],
        Forbidden::class => [403, 'FORBIDDEN'],
        HallNotFound::class => [404, 'HALL_NOT_FOUND'],
        SessionNotFound::class => [404, 'SESSION_NOT_FOUND'],
        FilmNotFound::class => [404, 'FILM_NOT_FOUND'],
        InvalidSession::class => [422, 'INVALID_SESSION'],
        SessionAlreadyOverlaps::class => [409, 'SESSION_ALREADY_OVERLAPS'],
        SessionAlreadyStarted::class => [409, 'SESSION_ALREADY_STARTED'],
        SessionHasBookings::class => [409, 'SESSION_HAS_BOOKINGS'],
        CatalogUnavailable::class => [503, 'CATALOG_UNAVAILABLE'],
        SalesUnavailable::class => [503, 'SALES_UNAVAILABLE'],
    ];

    public function __invoke(ExceptionEvent $event): void
    {
        $e = $event->getThrowable();
        $error = self::ERRORS[$e::class] ?? null;
        if ($error !== null) {
            $event->getRequest()->attributes->set(HttpObserver::ERROR_CODE, $error[1]);
            $event->setResponse(new ApiJsonResponse(['error' => $error[1], 'message' => $e->getMessage()], $error[0]));
        }
    }
}
