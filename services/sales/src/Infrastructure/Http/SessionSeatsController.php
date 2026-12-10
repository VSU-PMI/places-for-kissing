<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\ListSessionSeats\ListSessionSeatsHandler;
use App\Domain\Booking\BookingStatus;
use App\Domain\Session\Seat;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Операция listSessionSeats из contracts/sales.yaml.
 */
final class SessionSeatsController
{
    #[Route('/api/v1/sessions/{sessionId}/seats', name: 'session_seats', methods: ['GET'])]
    public function __invoke(string $sessionId, ListSessionSeatsHandler $listSeats): Response
    {
        $result = $listSeats($sessionId);

        return new ApiJsonResponse([
            'sessionId' => $result->session->id->toRfc4122(),
            'startsAt' => $result->session->startsAt->format('Y-m-d\TH:i:s\Z'),
            'price' => $result->session->price,
            'items' => array_map(static fn (Seat $seat): array => [
                'row' => $seat->row,
                'number' => $seat->number,
                'status' => match ($result->occupied[$seat->key()] ?? null) {
                    null => 'free',
                    BookingStatus::Paid => 'sold',
                    default => 'held',
                },
            ], $result->session->seats),
        ]);
    }
}
