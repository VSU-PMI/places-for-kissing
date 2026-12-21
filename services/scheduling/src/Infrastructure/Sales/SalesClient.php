<?php

declare(strict_types=1);

namespace App\Infrastructure\Sales;

use App\Domain\Session\SessionBookings;
use App\Infrastructure\Observability\RequestId;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Uid\Uuid;

/**
 * Число занятых мест сеанса из sales по HTTP (countOccupiedSeats в contracts/sales.yaml). Токен не нужен.
 */
final readonly class SalesClient implements SessionBookings
{
    public function __construct(private string $baseUrl, private RequestStack $requests)
    {
    }

    /**
     * @throws SalesUnavailable если узнать о бронях не удалось: считать сеанс свободным в этом случае нельзя
     */
    public function existFor(Uuid $sessionId): bool
    {
        $request = $this->requests->getMainRequest();
        $context = stream_context_create(['http' => [
            'method' => 'GET',
            'timeout' => 5,
            'ignore_errors' => true,
            'header' => [
                'Accept: application/json',
                RequestId::HEADER . ': ' . ($request === null ? RequestId::generate() : RequestId::get($request)),
            ],
        ]]);
        $body = @file_get_contents(rtrim($this->baseUrl, '/') . '/api/v1/sessions/' . $sessionId->toRfc4122() . '/occupied-seats', false, $context);
        if ($body === false) {
            throw new SalesUnavailable('Could not reach sales');
        }
        if (preg_match('/^HTTP\/\S+\s+200\b/', $http_response_header[0] ?? '') !== 1) {
            throw new SalesUnavailable('Sales returned an error');
        }

        $count = json_decode($body, true)['count'] ?? null;
        if (!is_int($count)) {
            throw new SalesUnavailable('Sales response does not match the contract');
        }

        return $count > 0;
    }
}
