<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\FilmReferences\UnknownFilmReference;
use App\Domain\Film\FilmNotFound;
use App\Domain\Genre\GenreAlreadyExists;
use App\Domain\Genre\GenreInUse;
use App\Domain\Genre\GenreNotFound;
use App\Domain\Person\PersonInUse;
use App\Domain\Person\PersonNotFound;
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
        // Ссылка на жанр или человека, которых нет в справочнике, — ошибка данных запроса.
        UnknownFilmReference::class => [Response::HTTP_UNPROCESSABLE_ENTITY, 'VALIDATION_FAILED'],
        FilmNotFound::class => [Response::HTTP_NOT_FOUND, 'FILM_NOT_FOUND'],
        GenreNotFound::class => [Response::HTTP_NOT_FOUND, 'GENRE_NOT_FOUND'],
        GenreAlreadyExists::class => [Response::HTTP_CONFLICT, 'GENRE_ALREADY_EXISTS'],
        GenreInUse::class => [Response::HTTP_CONFLICT, 'GENRE_IN_USE'],
        PersonNotFound::class => [Response::HTTP_NOT_FOUND, 'PERSON_NOT_FOUND'],
        PersonInUse::class => [Response::HTTP_CONFLICT, 'PERSON_IN_USE'],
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
