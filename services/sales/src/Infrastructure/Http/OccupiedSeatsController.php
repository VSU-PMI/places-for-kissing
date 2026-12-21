<?php

declare(strict_types=1);

namespace App\Infrastructure\Http;

use App\Application\CountOccupiedSeats\CountOccupiedSeatsHandler;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Операция countOccupiedSeats из contracts/sales.yaml.
 */
final class OccupiedSeatsController
{
    #[Route('/api/v1/sessions/{sessionId}/occupied-seats', name: 'occupied_seats', methods: ['GET'])]
    public function __invoke(string $sessionId, CountOccupiedSeatsHandler $countSeats): Response
    {
        return new ApiJsonResponse(['count' => $countSeats($sessionId)]);
    }
}
