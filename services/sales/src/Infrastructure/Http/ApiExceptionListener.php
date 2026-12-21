<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\Booking\BookingAlreadyPaid;
use App\Domain\Booking\BookingCancelled;
use App\Domain\Booking\BookingExpired;
use App\Domain\Booking\BookingNotFound;
use App\Domain\Booking\SeatAlreadyTaken;
use App\Domain\Booking\TicketNotFound;
use App\Domain\Session\SeatNotFound;
use App\Domain\Session\SessionAlreadyStarted;
use App\Domain\Session\SessionNotFound;
use App\Infrastructure\Observability\HttpObserver;
use App\Infrastructure\Scheduling\SchedulingUnavailable;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Превращает известные исключения в ответ {"error": "КОД", "message": "Описание"} из контракта.
 * Остальные исключения обрабатывает Symfony.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class ApiExceptionListener
{
    /**
     * Класс исключения → HTTP-статус и код ошибки.
     */
    private const array ERRORS = [
        MalformedRequest::class => [Response::HTTP_BAD_REQUEST, 'MALFORMED_REQUEST'],
        ValidationFailed::class => [Response::HTTP_UNPROCESSABLE_ENTITY, 'VALIDATION_FAILED'],
        Unauthorized::class => [Response::HTTP_UNAUTHORIZED, 'UNAUTHORIZED'],
        Forbidden::class => [Response::HTTP_FORBIDDEN, 'FORBIDDEN'],
        SessionNotFound::class => [Response::HTTP_NOT_FOUND, 'SESSION_NOT_FOUND'],
        SessionAlreadyStarted::class => [Response::HTTP_CONFLICT, 'SESSION_ALREADY_STARTED'],
        SeatNotFound::class => [Response::HTTP_UNPROCESSABLE_ENTITY, 'SEAT_NOT_FOUND'],
        SeatAlreadyTaken::class => [Response::HTTP_CONFLICT, 'SEAT_ALREADY_TAKEN'],
        BookingNotFound::class => [Response::HTTP_NOT_FOUND, 'BOOKING_NOT_FOUND'],
        TicketNotFound::class => [Response::HTTP_NOT_FOUND, 'TICKET_NOT_FOUND'],
        BookingExpired::class => [Response::HTTP_CONFLICT, 'BOOKING_EXPIRED'],
        BookingCancelled::class => [Response::HTTP_CONFLICT, 'BOOKING_CANCELLED'],
        BookingAlreadyPaid::class => [Response::HTTP_CONFLICT, 'BOOKING_ALREADY_PAID'],
        SchedulingUnavailable::class => [Response::HTTP_SERVICE_UNAVAILABLE, 'SCHEDULING_UNAVAILABLE'],
    ];

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $error = self::ERRORS[$exception::class] ?? null;
        if ($error === null) {
            return;
        }

        [$status, $code] = $error;
        $event->getRequest()->attributes->set(HttpObserver::ERROR_CODE, $code);
        $event->setResponse(new ApiJsonResponse(['error' => $code, 'message' => $exception->getMessage()], $status));
    }
}
