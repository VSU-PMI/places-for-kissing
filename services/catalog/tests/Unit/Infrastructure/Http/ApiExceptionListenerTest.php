<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Http;

use App\Infrastructure\Http\ApiExceptionListener;
use App\Infrastructure\Http\MalformedRequest;
use App\Infrastructure\Http\ValidationFailed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiExceptionListenerTest extends TestCase
{
    #[DataProvider('knownExceptions')]
    public function testTurnsKnownExceptionIntoErrorResponse(\Throwable $exception, int $status, string $body): void
    {
        $event = $this->handle($exception);

        $response = $event->getResponse();
        self::assertNotNull($response);
        self::assertSame($status, $response->getStatusCode());
        self::assertSame($body, $response->getContent());
    }

    /**
     * @return iterable<string, array{\Throwable, int, string}>
     */
    public static function knownExceptions(): iterable
    {
        yield 'malformed request' => [
            new MalformedRequest('Request body is not valid JSON'),
            400,
            '{"error":"MALFORMED_REQUEST","message":"Request body is not valid JSON"}',
        ];
        yield 'validation failed, Cyrillic is not escaped' => [
            new ValidationFailed('name: «Боевик»'),
            422,
            '{"error":"VALIDATION_FAILED","message":"name: «Боевик»"}',
        ];
    }

    public function testLeavesOtherExceptionsToSymfony(): void
    {
        $event = $this->handle(new \RuntimeException('Database is down'));

        self::assertNull($event->getResponse());
    }

    private function handle(\Throwable $exception): ExceptionEvent
    {
        $event = new ExceptionEvent(
            $this->createStub(HttpKernelInterface::class),
            Request::create('/api/v1/genres', 'POST'),
            HttpKernelInterface::MAIN_REQUEST,
            $exception,
        );

        (new ApiExceptionListener())($event);

        return $event;
    }
}
