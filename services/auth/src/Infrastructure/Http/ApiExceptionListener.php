<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Domain\User\InvalidCredentials;
use App\Domain\User\LoginAlreadyTaken;
use App\Domain\User\UserNotFound;
use App\Infrastructure\Observability\HttpObserver;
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
        InvalidCredentials::class => [Response::HTTP_UNAUTHORIZED, 'INVALID_CREDENTIALS'],
        LoginAlreadyTaken::class => [Response::HTTP_CONFLICT, 'LOGIN_ALREADY_TAKEN'],
        UserNotFound::class => [Response::HTTP_NOT_FOUND, 'USER_NOT_FOUND'],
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
